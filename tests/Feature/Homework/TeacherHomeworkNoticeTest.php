<?php

namespace Tests\Feature\Homework;

use App\Enums\AnnouncementType;
use App\Enums\HomeworkKind;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang "Báo lịch cho lớp" của giáo viên qua HTTP thật: route, EnsureRole, controller, request,
 * HomeworkNoticeService (HomeworkPolicy) và view.
 */
class TeacherHomeworkNoticeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private Teacher $teacher;

    private TeachingAssignment $assignment;

    private User $studentUser;

    private User $guardianUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->class = $this->classNamed('12A1');
        $this->math = $this->subject('TOAN');

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->assignment = $this->assign($this->teacher, $this->class, $this->math);

        $this->period(1, '07:00:00', '07:45:00');
        $this->period(2, '07:50:00', '08:35:00');

        [$this->studentUser, $this->guardianUser] = $this->studentIn($this->class, 'HS001');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    private function subject(string $code): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function assign(Teacher $teacher, SchoolClass $class, Subject $subject): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);
    }

    private function period(int $number, string $start, string $end): Period
    {
        return Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => $number,
            'start_time' => $start,
            'end_time' => $end,
        ]);
    }

    /**
     * Học sinh có tài khoản học sinh và tài khoản phụ huynh, đang học lớp (hoặc đã rời lớp).
     *
     * @return array{0: User, 1: User}
     */
    private function studentIn(SchoolClass $class, string $code, bool $left = false): array
    {
        $studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $student = Student::forceCreate([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'parent_user_id' => $guardianUser->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::forceCreate([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'left_at' => $left ? '2026-10-01' : null,
        ]);

        return [$studentUser, $guardianUser];
    }

    private function homeworkOf(
        Teacher $teacher,
        string $title = 'Lam bai 1',
        ?string $date = null,
        HomeworkKind $kind = HomeworkKind::Homework,
        ?SchoolClass $class = null,
    ): Homework {
        return Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $teacher->id,
            'kind' => $kind,
            'period_id' => null,
            'title' => $title,
            'description' => null,
            'due_at' => ($date ?? today()->addDays(3)->toDateString()).' 00:00:00',
        ]);
    }

    /** @return array<string, User> tài khoản không phải giáo viên */
    private function nonTeacherUsers(): array
    {
        $make = fn (string $state): User => User::factory()->passwordChanged()->{$state}()
            ->create(['school_id' => $this->school->id]);

        return ['student' => $make('student'), 'guardian' => $make('guardian'), 'admin' => $make('admin')];
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'assignment_id' => $this->assignment->id,
            'kind' => HomeworkKind::Test->value,
            'content' => 'Kiem tra 15 phut chuong 2',
            'date' => today()->addDays(2)->toDateString(),
            'period' => 1,
            'note' => 'Mang may tinh',
        ], $override);
    }

    // ---------------------------------------------------------------- truy cập

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('teacher.homework.index'))->assertRedirect(route('login'));
        $this->post(route('teacher.homework.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_vai_tro_khac_giao_vien_bi_403(): void
    {
        $homework = $this->homeworkOf($this->teacher);

        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)->get(route('teacher.homework.index'))->assertForbidden();
            $this->actingAs($user)->post(route('teacher.homework.store'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('teacher.homework.edit', $homework))->assertForbidden();
        }

        $this->assertSame(1, Homework::query()->count());
    }

    public function test_tai_khoan_giao_vien_khong_co_ho_so_giao_vien_bi_403(): void
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->actingAs($user)->get(route('teacher.homework.index'))->assertForbidden();
    }

    // ---------------------------------------------------------------- danh sách

    public function test_trang_bao_lich_chi_hien_muc_cua_chinh_minh(): void
    {
        [, $otherTeacher] = $this->teacher('GV002');
        $this->homeworkOf($this->teacher, 'Muc cua toi');
        $otherClass = $this->classNamed('12A2');
        $this->assign($otherTeacher, $otherClass, $this->math);
        $this->homeworkOf($otherTeacher, 'Muc cua nguoi khac', class: $otherClass);

        $response = $this->actingAs($this->teacherUser)->get(route('teacher.homework.index'));

        $response->assertOk()
            ->assertViewIs('teacher.homework.index')
            ->assertSee('Muc cua toi')
            ->assertDontSee('Muc cua nguoi khac');
        $response->assertViewHas('homeworks', fn ($items): bool => $items->count() === 1);
    }

    public function test_trang_bao_lich_co_khung_cuon_va_bo_chon_ngay(): void
    {
        $this->homeworkOf($this->teacher, 'Muc cua toi');

        $html = $this->actingAs($this->teacherUser)->get(route('teacher.homework.index'))->getContent();

        $this->assertStringContainsString('js/teacher-homework.js', $html);
        $this->assertStringContainsString('js/teacher-date-picker.js', $html);
        $this->assertStringContainsString('data-hw-scroll', $html);
        $this->assertStringContainsString('data-tch-pick="field"', $html);
        $this->assertStringContainsString('name="date"', $html);
    }

    public function test_menu_bao_lich_co_va_duoc_danh_dau_aria_current(): void
    {
        $html = $this->actingAs($this->teacherUser)->get(route('teacher.homework.index'))->getContent();

        $homeworkHref = preg_quote(route('teacher.homework.index'), '/');
        $scoresHref = preg_quote(route('teacher.scores.index'), '/');

        $this->assertMatchesRegularExpression('/href="'.$homeworkHref.'"\s+aria-current="page"/', $html);
        $this->assertDoesNotMatchRegularExpression('/href="'.$scoresHref.'"\s+aria-current="page"/', $html);
        $this->assertStringContainsString('Báo lịch', $html);
    }

    // ---------------------------------------------------------------- tạo

    public function test_tao_bao_lich_thanh_cong_va_gui_thong_bao(): void
    {
        // Học sinh đã rời lớp thì không nhận thông báo.
        $this->studentIn($this->class, 'HS002', left: true);

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload())
            ->assertRedirect(route('teacher.homework.index'))
            ->assertSessionHas('status', 'Đã báo lịch cho lớp 12A1, môn Mon TOAN.');

        $homework = Homework::query()->sole();
        $this->assertSame(HomeworkKind::Test, $homework->kind);
        $this->assertSame('Kiem tra 15 phut chuong 2', $homework->title);
        $this->assertSame('Mang may tinh', $homework->description);
        $this->assertSame($this->teacher->id, $homework->teacher_id);
        $this->assertSame($this->class->id, $homework->class_id);
        $this->assertSame(1, $homework->period->number);
        $this->assertSame(today()->addDays(2)->toDateString(), $homework->due_at->toDateString());

        $announcement = Announcement::query()->sole();
        $this->assertSame(AnnouncementType::Homework, $announcement->type);
        $this->assertSame($this->class->id, $announcement->class_id);

        $recipientIds = AnnouncementRecipient::query()->pluck('user_id')->sort()->values()->all();
        $expected = collect([$this->studentUser->id, $this->guardianUser->id])->sort()->values()->all();
        $this->assertSame($expected, $recipientIds);
    }

    public function test_tao_khong_chon_tiet_van_thanh_cong(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['period' => '', 'note' => '']))
            ->assertRedirect(route('teacher.homework.index'));

        $homework = Homework::query()->sole();
        $this->assertNull($homework->period_id);
        $this->assertNull($homework->description);
    }

    public function test_gui_assignment_cua_giao_vien_khac_thi_403(): void
    {
        [$otherUser, $otherTeacher] = $this->teacher('GV002');
        $otherAssignment = $this->assign($otherTeacher, $this->classNamed('12A2'), $this->math);

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['assignment_id' => $otherAssignment->id]))
            ->assertForbidden();

        $this->assertSame(0, Homework::query()->count());
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_ngay_qua_khu_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['date' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('date');

        $this->assertSame(0, Homework::query()->count());
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_hom_nay_van_duoc_chap_nhan(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['date' => today()->toDateString()]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('teacher.homework.index'));

        $this->assertSame(1, Homework::query()->count());
    }

    public function test_noi_dung_rong_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['content' => '']))
            ->assertSessionHasErrors('content');

        $this->assertSame(0, Homework::query()->count());
    }

    public function test_noi_dung_qua_200_ky_tu_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['content' => str_repeat('a', 201)]))
            ->assertSessionHasErrors('content');

        $this->assertSame(0, Homework::query()->count());
    }

    public function test_tiet_khong_ton_tai_trong_truong_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['period' => 25]))
            ->assertSessionHasErrors('period');

        $this->assertSame(0, Homework::query()->count());
    }

    public function test_loai_khong_hop_le_va_thieu_lop_mon_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['kind' => 'khong-co']))
            ->assertSessionHasErrors('kind');

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homework.store'), $this->payload(['assignment_id' => '']))
            ->assertSessionHasErrors('assignment_id');

        $this->assertSame(0, Homework::query()->count());
    }

    // ---------------------------------------------------------------- sửa

    public function test_mo_trang_sua_cua_chinh_minh(): void
    {
        $homework = $this->homeworkOf($this->teacher, 'Lam bai tap trang 10');

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.homework.edit', $homework))
            ->assertOk()
            ->assertViewIs('teacher.homework.edit')
            ->assertSee('Lam bai tap trang 10')
            ->assertSee('12A1 · Mon TOAN');
    }

    public function test_sua_thanh_cong_khong_gui_lai_thong_bao(): void
    {
        $homework = $this->homeworkOf($this->teacher, 'Lam bai 1');

        $this->actingAs($this->teacherUser)
            ->put(route('teacher.homework.update', $homework), [
                'kind' => HomeworkKind::Other->value,
                'content' => 'Noi dung moi',
                'date' => today()->addDays(5)->toDateString(),
                'period' => 2,
                'note' => 'Ghi chu moi',
            ])
            ->assertRedirect(route('teacher.homework.index'))
            ->assertSessionHas('status', 'Đã cập nhật báo lịch.');

        $homework->refresh();
        $this->assertSame(HomeworkKind::Other, $homework->kind);
        $this->assertSame('Noi dung moi', $homework->title);
        $this->assertSame('Ghi chu moi', $homework->description);
        $this->assertSame(2, $homework->period->number);
        $this->assertSame(today()->addDays(5)->toDateString(), $homework->due_at->toDateString());
        $this->assertSame($this->class->id, $homework->class_id);
        $this->assertSame(1, Announcement::query()->count());
    }

    public function test_sua_duoc_muc_co_ngay_o_qua_khu(): void
    {
        $homework = $this->homeworkOf($this->teacher, 'Muc cu', today()->subDays(4)->toDateString());

        $this->actingAs($this->teacherUser)
            ->put(route('teacher.homework.update', $homework), [
                'kind' => HomeworkKind::Homework->value,
                'content' => 'Muc cu da sua',
                'date' => today()->subDays(4)->toDateString(),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('teacher.homework.index'));

        $this->assertSame('Muc cu da sua', $homework->refresh()->title);
    }

    public function test_sua_voi_noi_dung_rong_bi_tu_choi(): void
    {
        $homework = $this->homeworkOf($this->teacher, 'Giu nguyen');

        $this->actingAs($this->teacherUser)
            ->put(route('teacher.homework.update', $homework), [
                'kind' => HomeworkKind::Homework->value,
                'content' => '',
                'date' => today()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('content');

        $this->assertSame('Giu nguyen', $homework->refresh()->title);
    }

    // ---------------------------------------------------------------- xóa

    public function test_xoa_muc_cua_chinh_minh(): void
    {
        $homework = $this->homeworkOf($this->teacher);

        $this->actingAs($this->teacherUser)
            ->delete(route('teacher.homework.destroy', $homework))
            ->assertRedirect(route('teacher.homework.index'))
            ->assertSessionHas('status', 'Đã xóa báo lịch.');

        $this->assertSame(0, Homework::query()->count());
    }

    // ---------------------------------------------------------------- giáo viên khác

    public function test_giao_vien_khac_khong_sua_hoac_xoa_duoc(): void
    {
        [$otherUser, $otherTeacher] = $this->teacher('GV002');
        // Cùng dạy lớp này (môn khác), nhưng không phải người tạo mục.
        $this->assign($otherTeacher, $this->class, $this->subject('VAN'));
        $homework = $this->homeworkOf($this->teacher, 'Cua GV001');

        $this->actingAs($otherUser)->get(route('teacher.homework.edit', $homework))->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('teacher.homework.update', $homework), [
                'kind' => HomeworkKind::Homework->value,
                'content' => 'Bi sua trai phep',
                'date' => today()->addDay()->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)->delete(route('teacher.homework.destroy', $homework))->assertForbidden();

        $this->assertSame(1, Homework::query()->count());
        $this->assertSame('Cua GV001', $homework->refresh()->title);
    }
}