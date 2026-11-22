<?php

namespace Tests\Feature\Goals;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Goal;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;
use App\Services\Goals\GoalProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tiến độ mục tiêu học kỳ: đạt hay chưa, còn thiếu bao nhiêu, bỏ qua mục tiêu kỳ khác hoặc học sinh khác.
 * ĐTB dựng tay trong SemesterReport: Toán 7.9, Văn 9.0, chung 8.5.
 */
class GoalProgressServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private Student $student;

    private Subject $math;

    private Subject $literature;

    private GoalProgressService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GoalProgressService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->semester = $this->semesterNumber(1);
        $this->student = $this->newStudent('HS001');
        $this->math = $this->subject('TOAN');
        $this->literature = $this->subject('VAN');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function semesterNumber(int $number): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => $number,
            'start_date' => $number === 1 ? '2026-09-05' : '2027-01-25',
            'end_date' => $number === 1 ? '2027-01-15' : '2027-05-31',
        ]);
    }

    private function newStudent(string $code): Student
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

    private function goal(?Subject $subject, string $value, ?Semester $semester = null, ?Student $student = null): Goal
    {
        return Goal::create([
            'school_id' => $this->school->id,
            'student_id' => ($student ?? $this->student)->id,
            'academic_year_id' => $this->year->id,
            'semester_id' => ($semester ?? $this->semester)->id,
            'subject_id' => $subject?->id,
            'target_value' => $value,
        ]);
    }

    private function report(bool $provisional = false): SemesterReport
    {
        return new SemesterReport(
            $this->semester,
            12,
            [
                new SubjectAverage($this->math->id, 'Mon TOAN', '7.9', $provisional),
                new SubjectAverage($this->literature->id, 'Mon VAN', '9.0', false),
            ],
            '8.5',
            $provisional,
        );
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_khong_co_muc_tieu_thi_danh_sach_rong(): void
    {
        $this->assertSame([], $this->service->forSemester($this->student, $this->report()));
    }

    public function test_muc_tieu_dtb_chung_da_dat(): void
    {
        $this->goal(null, '8.00');

        $item = $this->service->forSemester($this->student, $this->report())[0];

        $this->assertNull($item->subjectId);
        $this->assertSame('Điểm trung bình', $item->label);
        $this->assertSame('8.0', $item->target);
        $this->assertSame('8.5', $item->current);
        $this->assertTrue($item->reached());
        $this->assertSame(100, $item->percent());
        $this->assertNull($item->remaining());
    }

    public function test_muc_tieu_mon_chua_dat_thi_bao_con_thieu_va_phan_tram(): void
    {
        $this->goal($this->math, '8.50');

        $item = $this->service->forSemester($this->student, $this->report())[0];

        $this->assertSame($this->math->id, $item->subjectId);
        $this->assertSame('Mon TOAN', $item->label);
        $this->assertSame('7.9', $item->current);
        $this->assertFalse($item->reached());
        $this->assertSame(92, $item->percent());
        $this->assertSame('0,6', $item->remaining());
    }

    public function test_mon_chua_co_diem_cong_bo_thi_khong_co_diem_hien_tai(): void
    {
        $other = $this->subject('SU');
        $this->goal($other, '7.00');

        $item = $this->service->forSemester($this->student, $this->report())[0];

        $this->assertNull($item->current);
        $this->assertFalse($item->reached());
        $this->assertSame(0, $item->percent());
        $this->assertNull($item->remaining());
    }

    public function test_bo_qua_muc_tieu_cua_ky_khac_va_hoc_sinh_khac(): void
    {
        $this->goal(null, '9.00', $this->semesterNumber(2));
        $this->goal(null, '9.00', null, $this->newStudent('HS002'));

        $this->assertSame([], $this->service->forSemester($this->student, $this->report()));
    }

    public function test_sap_xep_dtb_chung_truoc_roi_cac_mon_theo_ten(): void
    {
        $this->goal($this->literature, '9.00');
        $this->goal($this->math, '8.00');
        $this->goal(null, '8.00');

        $labels = array_map(
            fn ($item): string => $item->label,
            $this->service->forSemester($this->student, $this->report()),
        );

        $this->assertSame(['Điểm trung bình', 'Mon TOAN', 'Mon VAN'], $labels);
    }

    public function test_diem_tam_tinh_duoc_giu_co(): void
    {
        $this->goal($this->math, '8.00');

        $item = $this->service->forSemester($this->student, $this->report(provisional: true))[0];

        $this->assertTrue($item->provisional);
    }
}