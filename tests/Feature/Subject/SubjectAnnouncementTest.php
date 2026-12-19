<?php

namespace Tests\Feature\Subject;

use App\Enums\AnnouncementType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Subject\SubjectAnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private User $teacherUser;

    private Teacher $teacher;

    private Subject $math;

    private TeachingAssignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => null,
        ]);

        $this->math = $this->subject('TOAN', 'Mon Toan Thu');
        $this->assignment = $this->assign($this->teacher, $this->math);
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $user->id,
            'teacher_code' => $code, 'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function subject(string $code, string $name): Subject
    {
        return Subject::create([
            'school_id' => $this->school->id, 'code' => $code, 'name' => $name,
            'type' => SubjectType::Scored, 'is_elective' => false,
        ]);
    }

    private function assign(Teacher $teacher, Subject $subject): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $teacher->id,
            'class_id' => $this->class->id, 'subject_id' => $subject->id,
        ]);
    }

    /** @return array{0: Student, 1: ?User, 2: ?User} học sinh, tài khoản học sinh, tài khoản phụ huynh */
    private function student(string $code, bool $withUser = true, bool $withGuardian = true, bool $left = false): array
    {
        $studentUser = $withUser ? User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]) : null;
        $guardian = $withGuardian ? User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]) : null;

        $student = Student::create([
            'school_id' => $this->school->id, 'user_id' => $studentUser?->id, 'parent_user_id' => $guardian?->id,
            'student_code' => $code, 'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);

        $row = ['class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id];
        $left ? ClassStudent::forceCreate($row + ['left_at' => '2026-10-01']) : ClassStudent::create($row);

        return [$student, $studentUser, $guardian];
    }

    private function payload(array $override = []): array
    {
        return $override + ['title' => 'Nop bai tap', 'body' => 'Em nop bai truoc thu Sau.', 'audience' => 'all'];
    }

    private function postUrl(?TeachingAssignment $assignment = null): string
    {
        return route('teacher.subject.announce.store', ($assignment ?? $this->assignment)->id);
    }

    private function getUrl(?TeachingAssignment $assignment = null): string
    {
        return route('teacher.subject.announce', ($assignment ?? $this->assignment)->id);
    }

    /** @return list<int> */
    private function recipientIds(): array
    {
        return AnnouncementRecipient::query()->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
    }

    public function test_gui_cho_hoc_sinh_va_phu_huynh_bo_em_da_roi_lop_va_ghi_nhat_ky(): void
    {
        [, $u1, $g1] = $this->student('HS001');
        [, $u2] = $this->student('HS002', true, false);
        $this->student('HS003', true, true, true);

        $this->actingAs($this->teacherUser)
            ->post($this->postUrl(), $this->payload())
            ->assertRedirect($this->getUrl())
            ->assertSessionHas('status', 'Đã gửi thông báo cho 3 tài khoản.');

        $expected = [$u1->id, $g1->id, $u2->id];
        sort($expected);
        $this->assertSame($expected, $this->recipientIds());

        $announcement = Announcement::query()->sole();
        $this->assertSame(AnnouncementType::General, $announcement->type);
        $this->assertSame($this->class->id, $announcement->class_id);
        $this->assertSame($this->teacherUser->id, $announcement->created_by);
        $this->assertStringContainsString('Em nop bai truoc thu Sau.', $announcement->body);
        $this->assertStringContainsString($this->teacherUser->full_name, $announcement->body);
        $this->assertStringContainsString('môn Mon Toan Thu', $announcement->body);
        $this->assertStringContainsString('lớp 12A1', $announcement->body);

        $log = ActivityLog::query()->sole();
        $this->assertSame(SubjectAnnouncementService::LOG_ACTION, $log->action);
        $this->assertSame($this->teacherUser->id, $log->user_id);
        $this->assertSame('teaching_assignment', $log->subject_type);
        $this->assertSame($this->assignment->id, $log->subject_id);
        $this->assertSame($announcement->id, $log->details['announcement_id']);
        $this->assertSame(3, $log->details['recipients']);
        $this->assertSame('all', $log->details['audience']);
    }

    public function test_chi_gui_cho_hoc_sinh_hoac_chi_phu_huynh(): void
    {
        [, $u1, $g1] = $this->student('HS001');

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['audience' => 'students']))->assertSessionHasNoErrors();
        $this->assertSame([$u1->id], $this->recipientIds());

        AnnouncementRecipient::query()->delete();
        Announcement::query()->delete();

        $this->post($this->postUrl(), $this->payload(['audience' => 'guardians']))->assertSessionHasNoErrors();
        $this->assertSame([$g1->id], $this->recipientIds());
    }

    public function test_du_lieu_sai_bi_tu_choi_va_khong_tao_gi(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['title' => '']))->assertSessionHasErrors('title');
        $this->post($this->postUrl(), $this->payload(['body' => str_repeat('a', 2001)]))->assertSessionHasErrors('body');
        $this->post($this->postUrl(), $this->payload(['audience' => 'teachers']))->assertSessionHasErrors('audience');

        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_nhom_khong_co_tai_khoan_thi_bao_loi_va_khong_tao_gi(): void
    {
        $this->student('HS001', false, false);

        $this->actingAs($this->teacherUser)
            ->post($this->postUrl(), $this->payload())
            ->assertSessionHasErrors('audience');

        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_trang_soan_hien_so_nguoi_nhan_va_lich_su_da_doc(): void
    {
        [, $u1] = $this->student('HS001');
        $this->student('HS002');

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['title' => 'Tin da gui']));
        AnnouncementRecipient::query()->where('user_id', $u1->id)->update(['read_at' => now()]);

        $this->get($this->getUrl())
            ->assertOk()
            ->assertViewIs('teacher.subject.announce')
            ->assertSee('Mon Toan Thu')
            ->assertSee('Học sinh và phụ huynh (4 tài khoản)')
            ->assertSee('Tin da gui')
            ->assertSee('1/4 đã đọc');
    }

    public function test_lich_su_chi_hien_thong_bao_cua_dung_phan_cong(): void
    {
        $this->student('HS001');
        $physics = $this->assign($this->teacher, $this->subject('LY', 'Mon Ly Thu'));

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['title' => 'Tin cua mon Toan']));

        $this->get($this->getUrl($physics))
            ->assertOk()
            ->assertDontSee('Tin cua mon Toan');
        $this->get($this->getUrl())->assertSee('Tin cua mon Toan');
    }

    public function test_trang_nhap_diem_co_nut_gui_thong_bao(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee($this->getUrl(), false);
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->getUrl())->assertForbidden();
        $this->actingAs($other)->post($this->postUrl(), $this->payload())->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->getUrl())->assertForbidden();
            $this->actingAs($user)->post($this->postUrl(), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());

        $this->app['auth']->forgetGuards();
        $this->get($this->getUrl())->assertRedirect(route('login'));
        $this->post($this->postUrl(), $this->payload())->assertRedirect(route('login'));
    }
}
