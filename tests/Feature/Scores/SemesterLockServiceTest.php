<?php

namespace Tests\Feature\Scores;

use App\Enums\ActivityAction;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Scores\ScorePublishService;
use App\Services\Scores\SemesterLockService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Khóa và mở khóa điểm học kỳ: trạng thái, nhật ký hoạt động, quyền, lý do mở khóa.
 */
class SemesterLockServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private User $admin;

    private SemesterLockService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new SemesterLockService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $this->admin = $this->user('admin');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function user(string $state, ?School $school = null): User
    {
        return User::factory()->passwordChanged()->{$state}()->create(['school_id' => ($school ?? $this->school)->id]);
    }

    private function student(string $code): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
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

    private function scoreOf(
        Student $student,
        Subject $subject,
        ScoreType $type = ScoreType::Regular,
        int $seq = 1,
        ScoreStatus $status = ScoreStatus::Draft,
    ): Score {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => '7.00',
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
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

    /** @return array<string, User> những người không được khóa hay mở khóa */
    private function notAllowed(): array
    {
        return [
            'admin truong khac' => $this->user('admin', School::factory()->create()),
            'giao vien' => $this->user('teacher'),
            'hoc sinh' => $this->user('student'),
            'phu huynh' => $this->user('guardian'),
        ];
    }

    // ---------------------------------------------------------------- khóa

    public function test_admin_khoa_hoc_ky_va_ghi_nhat_ky_hoat_dong(): void
    {
        $this->assertSame(0, $this->service->lock($this->admin, $this->semester));

        $this->assertTrue($this->semester->fresh()->isLocked());

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::SemesterLocked->value, $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($this->school->id, $log->school_id);
        $this->assertSame('semester', $log->subject_type);
        $this->assertSame($this->semester->id, $log->subject_id);
        $this->assertSame(1, $log->details['number']);
        $this->assertSame(0, $log->details['drafts_remaining']);
    }

    public function test_khoa_tra_ve_so_o_nhap_con_lai_va_khong_tu_cong_bo(): void
    {
        $student = $this->student('HS001');
        $math = $this->subject('TOAN');
        $this->scoreOf($student, $math, ScoreType::Regular, 1);
        $this->scoreOf($student, $math, ScoreType::Regular, 2);
        $this->scoreOf($student, $math, ScoreType::Midterm, 1, ScoreStatus::Published);

        $this->assertSame(2, $this->service->lock($this->admin, $this->semester));

        $this->assertSame(2, Score::query()->where('status', ScoreStatus::Draft->value)->count());
        $this->assertSame(2, ActivityLog::query()->sole()->details['drafts_remaining']);
    }

    public function test_khoa_hoc_ky_da_khoa_bi_tu_choi(): void
    {
        $this->service->lock($this->admin, $this->semester);

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->lock($this->admin, $this->semester),
            'Khoa hoc ky da khoa phai bi tu choi',
        );

        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_nguoi_khong_co_quyen_khong_khoa_duoc(): void
    {
        foreach ($this->notAllowed() as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->lock($user, $this->semester),
                "{$who} khong duoc khoa hoc ky",
            );
        }

        $this->assertFalse($this->semester->fresh()->isLocked());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    // ---------------------------------------------------------------- mở khóa

    public function test_mo_khoa_kem_ly_do_va_ghi_nhat_ky_hoat_dong(): void
    {
        $this->service->lock($this->admin, $this->semester);

        $this->service->unlock($this->admin, $this->semester, "  Sua diem nhap nham  \n");

        $this->assertFalse($this->semester->fresh()->isLocked());

        $log = ActivityLog::query()->where('action', ActivityAction::SemesterUnlocked->value)->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($this->semester->id, $log->subject_id);
        $this->assertSame('Sua diem nhap nham', $log->details['reason']);
        $this->assertNotEmpty($log->details['was_locked_at']);
    }

    public function test_mo_khoa_can_ly_do_hop_le(): void
    {
        $this->service->lock($this->admin, $this->semester);

        foreach (['', 'abc', '   ab   ', str_repeat('a', 256)] as $bad) {
            $this->assertRaises(
                ValidationException::class,
                fn () => $this->service->unlock($this->admin, $this->semester, $bad),
                'Ly do khong hop le phai bi tu choi',
            );
        }

        $this->assertTrue($this->semester->fresh()->isLocked());
        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_mo_khoa_hoc_ky_chua_khoa_bi_tu_choi(): void
    {
        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->unlock($this->admin, $this->semester, 'Mo khoa nham'),
            'Mo khoa hoc ky chua khoa phai bi tu choi',
        );

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_nguoi_khong_co_quyen_khong_mo_khoa_duoc(): void
    {
        $this->service->lock($this->admin, $this->semester);

        foreach ($this->notAllowed() as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->unlock($user, $this->semester, 'Sua diem nhap nham'),
                "{$who} khong duoc mo khoa hoc ky",
            );
        }

        $this->assertTrue($this->semester->fresh()->isLocked());
        $this->assertSame(1, ActivityLog::query()->count());
    }

    // ---------------------------------------------------------------- tác động lên công bố điểm

    public function test_khoa_chan_cong_bo_va_mo_khoa_cho_cong_bo_lai(): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);
        $math = $this->subject('TOAN');

        $teacherUser = $this->user('teacher');
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
        $assignment = TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $math->id,
        ]);

        $student = $this->student('HS001');
        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);
        $this->scoreOf($student, $math);

        $publisher = new ScorePublishService();

        $this->service->lock($this->admin, $this->semester);

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $publisher->publishBatch($teacherUser, $assignment, $this->semester),
            'Hoc ky da khoa khong duoc cong bo',
        );
        $this->assertSame(0, Score::query()->published()->count());

        $this->service->unlock($this->admin, $this->semester, 'Mo khoa de cong bo bo sung');

        $this->assertSame(1, $publisher->publishBatch($teacherUser, $assignment, $this->semester));
        $this->assertSame(1, Score::query()->published()->count());
    }
}
