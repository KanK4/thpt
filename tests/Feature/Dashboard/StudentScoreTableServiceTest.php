<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Services\Dashboard\StudentScoreTableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bảng điểm học kỳ của học sinh: chỉ điểm đã công bố, ô trống, ĐTB, môn nhận xét, môn không thuộc khối.
 * Toán (8, 7, 9 / GK 6 / CK 9) = 7.9; thiếu một cột TX (8, 7) = tạm tính 7.7.
 */
class StudentScoreTableServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70; // 3 cột thường xuyên mỗi học kỳ

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private Student $student;

    private Subject $math;

    private StudentScoreTableService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StudentScoreTableService();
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
        $this->enroll($this->student);

        $this->math = $this->subject('TOAN', 'Mon TOAN');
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

    private function enroll(Student $student, int $grade = 12): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => "{$grade}A".$student->id,
            'grade_level' => $grade,
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);
    }

    private function subject(string $code, string $name, SubjectType $type = SubjectType::Scored, ?int $grade = 12): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => $name,
            'type' => $type,
        ]);

        if ($grade !== null) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => self::PERIODS]);
        }

        return $subject;
    }

    private function score(
        Subject $subject,
        ScoreType $type,
        int $seq,
        string $value,
        ScoreStatus $status = ScoreStatus::Published,
        ?Semester $semester = null,
        ?Student $student = null,
    ): void {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => ($student ?? $this->student)->id,
            'subject_id' => $subject->id,
            'semester_id' => ($semester ?? $this->semester)->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    private function fillMath(ScoreStatus $status = ScoreStatus::Published): void
    {
        foreach (['8', '7', '9'] as $index => $value) {
            $this->score($this->math, ScoreType::Regular, $index + 1, $value, $status);
        }
        $this->score($this->math, ScoreType::Midterm, 1, '6', $status);
        $this->score($this->math, ScoreType::Final, 1, '9', $status);
    }

    private function comment(Subject $subject, ScoreStatus $status): void
    {
        CommentResult::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->semester->id,
            'result' => CommentOutcome::Pass,
            'status' => $status,
        ]);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_du_diem_cong_bo_thi_co_cac_o_va_dtb_chinh_thuc(): void
    {
        $this->fillMath();

        $table = $this->service->build($this->student, $this->semester);
        $row = $table->scored[0];

        $this->assertSame(12, $table->gradeLevel);
        $this->assertTrue($table->hasData());
        $this->assertSame($this->math->id, $row->subjectId);
        $this->assertSame('Mon TOAN', $row->subjectName);
        $this->assertSame(['8.00', '7.00', '9.00'], $row->regular);
        $this->assertSame('6.00', $row->midterm);
        $this->assertSame('9.00', $row->final);
        $this->assertSame('7.9', $row->average);
        $this->assertFalse($row->provisional);
        $this->assertSame('7.9', $table->overall);
        $this->assertFalse($table->provisional);
    }

    public function test_diem_nhap_khong_hien_va_mon_van_co_dong_trong(): void
    {
        $this->fillMath(ScoreStatus::Draft);

        $table = $this->service->build($this->student, $this->semester);
        $row = $table->scored[0];

        $this->assertFalse($table->hasData());
        $this->assertSame([null, null, null], $row->regular);
        $this->assertNull($row->midterm);
        $this->assertNull($row->final);
        $this->assertNull($row->average);
        $this->assertNull($table->overall);
    }

    public function test_cot_thuong_xuyen_thieu_la_null_va_dtb_tam_tinh(): void
    {
        $this->score($this->math, ScoreType::Regular, 1, '8');
        $this->score($this->math, ScoreType::Regular, 3, '9');
        $this->score($this->math, ScoreType::Regular, 2, '7', ScoreStatus::Draft);
        $this->score($this->math, ScoreType::Midterm, 1, '6');
        $this->score($this->math, ScoreType::Final, 1, '9');

        $row = $this->service->build($this->student, $this->semester)->scored[0];

        $this->assertSame(['8.00', null, '9.00'], $row->regular);
        $this->assertTrue($row->provisional);
    }

    public function test_thieu_mot_cot_thuong_xuyen_thi_tam_tinh_7_7(): void
    {
        $this->score($this->math, ScoreType::Regular, 1, '8');
        $this->score($this->math, ScoreType::Regular, 2, '7');
        $this->score($this->math, ScoreType::Midterm, 1, '6');
        $this->score($this->math, ScoreType::Final, 1, '9');

        $table = $this->service->build($this->student, $this->semester);

        $this->assertSame('7.7', $table->scored[0]->average);
        $this->assertTrue($table->scored[0]->provisional);
        $this->assertTrue($table->provisional);
    }

    public function test_khong_lay_diem_hoc_ky_khac_hoac_hoc_sinh_khac(): void
    {
        $other = $this->newStudent('HS002');
        $this->enroll($other);

        $this->score($this->math, ScoreType::Midterm, 1, '9', ScoreStatus::Published, $this->semesterNumber(2));
        $this->score($this->math, ScoreType::Midterm, 1, '9', ScoreStatus::Published, null, $other);

        $table = $this->service->build($this->student, $this->semester);

        $this->assertFalse($table->hasData());
        $this->assertNull($table->scored[0]->midterm);
    }

    public function test_chi_liet_ke_mon_co_o_khoi_cua_hoc_sinh_va_xep_theo_ten(): void
    {
        $this->subject('VAN', 'Mon A VAN');
        $this->subject('LY11', 'Mon Khoi 11', SubjectType::Scored, 11);
        $this->subject('NOLEVEL', 'Mon Khong Co Khoi', SubjectType::Scored, null);

        $names = array_map(
            fn ($row): string => $row->subjectName,
            $this->service->build($this->student, $this->semester)->scored,
        );

        $this->assertSame(['Mon A VAN', 'Mon TOAN'], $names);
    }

    public function test_mon_nhan_xet_chi_hien_ket_qua_da_cong_bo(): void
    {
        $published = $this->subject('GDTC', 'Mon GDTC', SubjectType::Commented);
        $draft = $this->subject('HDTN', 'Mon HDTN', SubjectType::Commented);
        $this->comment($published, ScoreStatus::Published);
        $this->comment($draft, ScoreStatus::Draft);

        $table = $this->service->build($this->student, $this->semester);

        $this->assertCount(2, $table->commented);
        $this->assertSame(CommentOutcome::Pass, $table->commented[0]->result);
        $this->assertNull($table->commented[1]->result);
        $this->assertTrue($table->hasData());
    }

    public function test_hoc_sinh_khong_co_lop_trong_nam_hoc_thi_bang_rong(): void
    {
        $stray = $this->newStudent('HS003');

        $table = $this->service->build($stray, $this->semester);

        $this->assertNull($table->gradeLevel);
        $this->assertSame([], $table->scored);
        $this->assertSame([], $table->commented);
        $this->assertFalse($table->hasData());
    }
}