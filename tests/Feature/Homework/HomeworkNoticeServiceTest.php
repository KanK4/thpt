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
use App\Services\Homework\HomeworkNoticeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Báo lịch cho lớp: tạo kèm thông báo, quyền tạo, sửa, xóa, kiểm tra dữ liệu.
 * Thời điểm cố định 2026-11-24 để không phụ thuộc ngày máy.
 */
class HomeworkNoticeServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private Teacher $teacher;

    private TeachingAssignment $assignment;

    private Student $student;

    private HomeworkNoticeService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->service = new HomeworkNoticeService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);

        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);

        [$this->teacherUser, $this->teacher] = $this->newTeacher('GV001');
        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
        ]);

        $this->student = $this->studentWithAccounts('HS001');

        Period::forceCreate(['school_id' => $this->school->id, 'number' => 3, 'start_time' => '09:00', 'end_time' => '09:45']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    /** @return array{0: User, 1: Teacher} */
    private function newTeacher(string $code): array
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

    private function studentWithAccounts(string $code): Student
    {
        $studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'parent_user_id' => $guardianUser->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $this->class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function create(?User $actor = null, HomeworkKind $kind = HomeworkKind::Test, string $content = 'Kiem tra 15 phut', string $date = '2026-11-27', ?int $period = 3, ?string $note = 'Mang may tinh'): Homework
    {
        return $this->service->create($actor ?? $this->teacherUser, $this->assignment, $kind, $content, Carbon::parse($date), $period, $note);
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_tao_bao_lich_luu_du_thong_tin(): void
    {
        $homework = $this->create();

        $this->assertSame(HomeworkKind::Test, $homework->fresh()->kind);
        $this->assertSame('Kiem tra 15 phut', $homework->title);
        $this->assertSame('Mang may tinh', $homework->description);
        $this->assertSame('2026-11-27', $homework->due_at->toDateString());
        $this->assertSame($this->class->id, $homework->class_id);
        $this->assertSame($this->math->id, $homework->subject_id);
        $this->assertSame($this->teacher->id, $homework->teacher_id);
        $this->assertNotNull($homework->period_id);
    }

    public function test_tiet_va_ghi_chu_khong_bat_buoc(): void
    {
        $homework = $this->create(period: null, note: '  ');

        $this->assertNull($homework->period_id);
        $this->assertNull($homework->description);
    }

    public function test_tao_gui_mot_thong_bao_cho_hoc_sinh_va_phu_huynh_cua_lop(): void
    {
        $second = $this->studentWithAccounts('HS002');
        $this->create();

        $announcement = Announcement::query()->sole();
        $this->assertSame(AnnouncementType::Homework, $announcement->type);
        $this->assertSame($this->class->id, $announcement->class_id);
        $this->assertSame($this->teacherUser->id, $announcement->created_by);

        $expected = [$this->student->user_id, $this->student->parent_user_id, $second->user_id, $second->parent_user_id];
        $this->assertEqualsCanonicalizing($expected, AnnouncementRecipient::query()->pluck('user_id')->all());
    }

    public function test_hoc_sinh_da_roi_lop_khong_nhan_thong_bao(): void
    {
        $left = $this->studentWithAccounts('HS002');
        ClassStudent::query()->where('student_id', $left->id)->update(['left_at' => '2026-10-01']);

        $this->create();

        $this->assertEqualsCanonicalizing(
            [$this->student->user_id, $this->student->parent_user_id],
            AnnouncementRecipient::query()->pluck('user_id')->all(),
        );
    }

    public function test_giao_vien_khong_duoc_phan_cong_hoac_vai_tro_khac_khong_tao_duoc(): void
    {
        [$other] = $this->newTeacher('GV002');
        $users = [
            'giao vien khac' => $other,
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            'hoc sinh' => $this->student->user,
        ];

        foreach ($users as $who => $user) {
            $this->assertRaises(AuthorizationException::class, fn () => $this->create($user), "{$who} khong duoc bao lich");
        }

        $this->assertSame(0, Homework::query()->count());
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_du_lieu_sai_thi_bi_tu_choi_va_khong_luu(): void
    {
        $cases = [
            'noi dung rong' => fn () => $this->create(content: '   '),
            'noi dung qua dai' => fn () => $this->create(content: str_repeat('a', 201)),
            'ghi chu qua dai' => fn () => $this->create(note: str_repeat('a', 1001)),
            'ngay o qua khu' => fn () => $this->create(date: '2026-11-23'),
            'tiet khong ton tai' => fn () => $this->create(period: 99),
        ];

        foreach ($cases as $name => $action) {
            $this->assertRaises(ValidationException::class, $action, "{$name} phai bi tu choi");
        }

        $this->assertSame(0, Homework::query()->count());
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_ngay_hom_nay_duoc_chap_nhan(): void
    {
        $this->assertSame('2026-11-24', $this->create(date: '2026-11-24')->due_at->toDateString());
    }

    public function test_nguoi_tao_sua_duoc_va_khong_gui_lai_thong_bao(): void
    {
        $homework = $this->create();

        $this->service->update($this->teacherUser, $homework, HomeworkKind::Other, 'Noi dung moi', Carbon::parse('2026-11-20'), null, null);

        $fresh = $homework->fresh();
        $this->assertSame(HomeworkKind::Other, $fresh->kind);
        $this->assertSame('Noi dung moi', $fresh->title);
        $this->assertSame('2026-11-20', $fresh->due_at->toDateString());
        $this->assertNull($fresh->period_id);
        $this->assertSame(1, Announcement::query()->count());
    }

    public function test_giao_vien_khac_khong_sua_hoac_xoa_duoc(): void
    {
        $homework = $this->create();
        [$other] = $this->newTeacher('GV002');

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->update($other, $homework, HomeworkKind::Test, 'x', Carbon::parse('2026-11-27'), null, null),
            'Nguoi khac khong duoc sua',
        );
        $this->assertRaises(AuthorizationException::class, fn () => $this->service->delete($other, $homework), 'Nguoi khac khong duoc xoa');

        $this->assertSame('Kiem tra 15 phut', $homework->fresh()->title);
        $this->assertSame(1, Homework::query()->count());
    }

    public function test_nguoi_tao_xoa_duoc(): void
    {
        $homework = $this->create();

        $this->service->delete($this->teacherUser, $homework);

        $this->assertSame(0, Homework::query()->count());
    }
}