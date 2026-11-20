<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ĐTB từng môn và ĐTB chung của học sinh: chỉ điểm đã công bố, chính thức hay tạm tính, thứ tự học kỳ.
 */
class StudentReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70; // 3 cột thường xuyên mỗi học kỳ

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private Student $student;

    private Subject $math;

    private Subject $literature;

    private StudentReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StudentReportService();
        $this->school = School::factory()->create();

        $this->year = $this->academicYear('2026-2027', '2026-09-05', '2027-05-31', true);
        $this->semester = $this->semesterOf($this->year, 1, '2026-09-05', '2027-01-15');

        $this->student = $this->newStudent('HS001');
        $this->enroll($this->student, '12A2', 12, $this->year);

        $this->math = $this->subject('TOAN');
        $this->literature = $this->subject('VAN');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function academicYear(string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_current' => $current,
        ]);
    }

    private function semesterOf(AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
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

    private function enroll(Student $student, string $className, int $grade, AcademicYear $year): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $className,
            'grade_level' => $grade,
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
        ]);
    }

    /** Môn học có số tiết ở khối 11 và 12. */
    private function subject(string $code, SubjectType $type = SubjectType::Scored): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => $type,
        ]);

        foreach ([11, 12] as $grade) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => self::PERIODS]);
        }

        return $subject;
    }

    /** @param list<string> $regular */
    private function fill(
        Subject $subject,
        Semester $semester,
        array $regular,
        ?string $midterm,
        ?string $final,
        ScoreStatus $status = ScoreStatus::Published,
        ?Student $student = null,
    ): void {
        $student ??= $this->student;

        foreach ($regular as $index => $value) {
            $this->score($student, $subject, $semester, ScoreType::Regular, $index + 1, $value, $status);
        }
        if ($midterm !== null) {
            $this->score($student, $subject, $semester, ScoreType::Midterm, 1, $midterm, $status);
        }
        if ($final !== null) {
            $this->score($student, $subject, $semester, ScoreType::Final, 1, $final, $status);
        }
    }

    private function score(
        Student $student,
        Subject $subject,
        Semester $semester,
        ScoreType $type,
        int $seq,
        string $value,
        ScoreStatus $status,
    ): void {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_khong_co_diem_nao_thi_khong_co_bao_cao(): void
    {
        $this->assertSame([], $this->service->reports($this->student));
    }

    public function test_diem_nhap_chua_cong_bo_thi_khong_hien(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9', ScoreStatus::Draft);

        $this->assertSame([], $this->service->reports($this->student));
    }

    public function test_diem_nhap_khong_duoc_tinh_vao_dtb(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', null);
        // Điểm cuối kỳ còn là nháp: không được tính.
        $this->fill($this->math, $this->semester, [], null, '1', ScoreStatus::Draft);

        $subject = $this->service->reports($this->student)[0]->subjects[0];

        $this->assertSame('7.2', $subject->average);
        $this->assertTrue($subject->provisional);
    }

    public function test_du_diem_thi_dtb_mon_la_chinh_thuc(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');

        $reports = $this->service->reports($this->student);

        $this->assertCount(1, $reports);
        $subject = $reports[0]->subjects[0];
        $this->assertSame($this->math->id, $subject->subjectId);
        $this->assertSame('7.9', $subject->average);
        $this->assertFalse($subject->provisional);
        $this->assertSame('7.9', $reports[0]->overall);
        $this->assertFalse($reports[0]->provisional);
        $this->assertSame(12, $reports[0]->gradeLevel);
    }

    public function test_thieu_cot_thuong_xuyen_thi_chi_la_tam_tinh(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7'], '6', '9');

        $report = $this->service->reports($this->student)[0];

        $this->assertSame('7.7', $report->subjects[0]->average);
        $this->assertTrue($report->subjects[0]->provisional);
        $this->assertTrue($report->provisional);
    }

    public function test_dtb_chung_la_trung_binh_cac_mon(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->literature, $this->semester, ['9', '9', '9'], '9', '9');

        $report = $this->service->reports($this->student)[0];

        $this->assertSame(['7.9', '9.0'], array_map(fn ($s): string => $s->average, $report->subjects));
        $this->assertSame('8.5', $report->overall);
    }

    public function test_mon_nhan_xet_va_diem_hoc_sinh_khac_khong_duoc_tinh(): void
    {
        $this->fill($this->subject('GDTC', SubjectType::Commented), $this->semester, ['9'], '9', '9');

        $other = $this->newStudent('HS002');
        $this->enroll($other, '12A1', 12, $this->year);
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9', student: $other);

        $this->assertSame([], $this->service->reports($this->student));
    }

    public function test_khong_biet_khoi_cua_hoc_sinh_thi_tam_tinh(): void
    {
        $stray = $this->newStudent('HS003'); // chưa vào lớp nào
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9', student: $stray);

        $report = $this->service->reports($stray)[0];

        $this->assertNull($report->gradeLevel);
        $this->assertTrue($report->subjects[0]->provisional);
    }

    public function test_hoc_ky_xep_theo_thoi_gian_va_co_khoi_lop_tung_nam(): void
    {
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $oldSemester = $this->semesterOf($oldYear, 2, '2026-01-25', '2026-05-31');
        $this->enroll($this->student, '11A1', 11, $oldYear);

        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->math, $oldSemester, ['8', '7', '9'], '6', '9');

        $reports = $this->service->reports($this->student);

        $this->assertSame(
            [$oldSemester->id, $this->semester->id],
            array_map(fn (SemesterReport $r): int => $r->semester->id, $reports),
        );
        $this->assertSame([11, 12], array_map(fn (SemesterReport $r): ?int => $r->gradeLevel, $reports));
    }
}