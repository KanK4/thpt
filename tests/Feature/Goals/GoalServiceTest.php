<?php

namespace Tests\Feature\Goals;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Goal;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\Goals\GoalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Đặt, sửa, xóa mục tiêu học kỳ: chống trùng (kể cả NULL), kiểm trường, học kỳ, môn, quyền.
 */
class GoalServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private User $studentUser;

    private Student $student;

    private Subject $math;

    private GoalService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-22 09:00:00');

        $this->service = new GoalService();
        $this->school = School::factory()->create();

        $this->year = $this->academicYear($this->school, '2026-2027', '2026-09-05', '2027-05-31', true);
        $this->semester = $this->semesterOf($this->school, $this->year, 1, '2026-09-05', '2027-01-15');

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->student = $this->studentFor($this->studentUser, 'HS001');
        $this->enroll($this->student, $this->year, '12A1');

        $this->math = $this->subject($this->school, 'TOAN');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function academicYear(School $school, string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => $name, 'start_date' => $start, 'end_date' => $end, 'is_current' => $current,
        ]);
    }

    private function semesterOf(School $school, AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'number' => $number, 'start_date' => $start, 'end_date' => $end,
        ]);
    }

    private function studentFor(?User $user, string $code): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user?->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function enroll(Student $student, AcademicYear $year, string $className): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => $className, 'grade_level' => 12,
        ]);

        ClassStudent::create(['class_id' => $class->id, 'student_id' => $student->id, 'academic_year_id' => $year->id]);
    }

    private function subject(School $school, string $code, SubjectType $type = SubjectType::Scored): Subject
    {
        return Subject::forceCreate([
            'school_id' => $school->id, 'code' => $code, 'name' => "Mon {$code}", 'type' => $type,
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

    // ---------------------------------------------------------------- kiểm tra

    public function test_dat_muc_tieu_dtb_chung_lay_truong_va_nam_hoc_tu_hoc_ky(): void
    {
        $goal = $this->service->save($this->studentUser, $this->student, $this->semester, null, '8');

        $this->assertNull($goal->subject_id);
        $this->assertSame('8.00', $goal->fresh()->target_value);
        $this->assertSame($this->school->id, $goal->school_id);
        $this->assertSame($this->year->id, $goal->academic_year_id);
        $this->assertSame($this->semester->id, $goal->semester_id);
        $this->assertSame($this->student->id, $goal->student_id);
    }

    public function test_dat_lai_muc_tieu_dtb_chung_thi_sua_khong_tao_trung(): void
    {
        $this->service->save($this->studentUser, $this->student, $this->semester, null, '8');
        $this->service->save($this->studentUser, $this->student, $this->semester, null, '8.5');

        $this->assertSame(1, Goal::query()->count());
        $this->assertSame('8.50', Goal::query()->sole()->target_value);
    }

    public function test_muc_tieu_mon_va_dtb_chung_la_hai_muc_tieu_rieng(): void
    {
        $this->service->save($this->studentUser, $this->student, $this->semester, null, '8');
        $this->service->save($this->studentUser, $this->student, $this->semester, $this->math->id, '9');
        $this->service->save($this->studentUser, $this->student, $this->semester, $this->math->id, '9.5');

        $this->assertSame(2, Goal::query()->count());
        $this->assertSame('9.50', Goal::query()->where('subject_id', $this->math->id)->sole()->target_value);
    }

    public function test_muc_tieu_ngoai_khoang_hoac_sai_dinh_dang_bi_tu_choi(): void
    {
        foreach (['0.9', '10.1', '11', 'abc', '8.55', '', '-1'] as $bad) {
            $this->assertRaises(
                ValidationException::class,
                fn () => $this->service->save($this->studentUser, $this->student, $this->semester, null, $bad),
                "Gia tri \"{$bad}\" phai bi tu choi",
            );
        }

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_bien_cua_khoang_cho_phep_duoc_chap_nhan(): void
    {
        $this->service->save($this->studentUser, $this->student, $this->semester, null, '1');
        $this->service->save($this->studentUser, $this->student, $this->semester, null, '10');

        $this->assertSame('10.00', Goal::query()->sole()->target_value);
    }

    public function test_hoc_ky_da_ket_thuc_thi_khong_dat_duoc(): void
    {
        $oldYear = $this->academicYear($this->school, '2025-2026', '2025-09-05', '2026-05-31', false);
        $old = $this->semesterOf($this->school, $oldYear, 2, '2026-01-16', '2026-05-31');
        $this->enroll($this->student, $oldYear, '11A1');

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->save($this->studentUser, $this->student, $old, null, '8'),
            'Hoc ky da ket thuc khong duoc dat muc tieu',
        );
    }

    public function test_hoc_ky_cua_truong_khac_bi_tu_choi(): void
    {
        $other = School::factory()->create();
        $year = $this->academicYear($other, '2026-2027', '2026-09-05', '2027-05-31', true);
        $foreign = $this->semesterOf($other, $year, 1, '2026-09-05', '2027-01-15');

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->save($this->studentUser, $this->student, $foreign, null, '8'),
            'Hoc ky truong khac bi tu choi',
        );
    }

    public function test_hoc_sinh_khong_co_lop_trong_nam_hoc_thi_bi_tu_choi(): void
    {
        $stray = $this->studentFor(
            $user = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
            'HS002',
        );

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->save($user, $stray, $this->semester, null, '8'),
            'Hoc sinh chua co lop khong duoc dat muc tieu',
        );
    }

    public function test_mon_nhan_xet_hoac_mon_truong_khac_bi_tu_choi(): void
    {
        $commented = $this->subject($this->school, 'GDTC', SubjectType::Commented);
        $foreign = $this->subject(School::factory()->create(), 'TOAN2');

        foreach ([$commented->id, $foreign->id, 999999] as $subjectId) {
            $this->assertRaises(
                ValidationException::class,
                fn () => $this->service->save($this->studentUser, $this->student, $this->semester, $subjectId, '8'),
                "Mon {$subjectId} phai bi tu choi",
            );
        }

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_chi_chinh_hoc_sinh_moi_duoc_dat_muc_tieu(): void
    {
        $others = [
            'phu huynh' => User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            'giao vien' => User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            'hoc sinh khac' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->save($user, $this->student, $this->semester, null, '8'),
                "{$who} khong duoc dat muc tieu",
            );
        }

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_xoa_muc_tieu_cua_minh(): void
    {
        $goal = $this->service->save($this->studentUser, $this->student, $this->semester, null, '8');

        $this->service->delete($this->studentUser, $this->student, $goal);

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_khong_xoa_duoc_muc_tieu_cua_nguoi_khac_hoac_khi_khong_co_quyen(): void
    {
        $goal = $this->service->save($this->studentUser, $this->student, $this->semester, null, '8');

        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $other = $this->studentFor($otherUser, 'HS003');

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->delete($otherUser, $other, $goal),
            'Muc tieu cua hoc sinh khac khong duoc xoa qua ho so cua minh',
        );
        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->delete($otherUser, $this->student, $goal),
            'Nguoi khac khong duoc xoa muc tieu',
        );

        $this->assertSame(1, Goal::query()->count());
    }
}