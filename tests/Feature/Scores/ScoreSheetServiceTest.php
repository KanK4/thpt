<?php

namespace Tests\Feature\Scores;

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
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Grading\GradeCalculator;
use App\Services\Scores\ScoreSheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Dựng bảng nhập điểm: học sinh của lớp, điểm đã có, số cột thường xuyên, có nhập được không.
 */
class ScoreSheetServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    private TeachingAssignment $assignment;

    private ScoreSheetService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ScoreSheetService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->semester = $this->semester(1);

        $this->class = $this->classNamed('12A1');
        $this->math = $this->subject('TOAN');
        $this->assignment = $this->assign($this->math);
    }

    private function semester(int $number): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => $number,
            'start_date' => $number === 1 ? '2026-09-05' : '2027-01-25',
            'end_date' => $number === 1 ? '2027-01-15' : '2027-05-31',
        ]);
    }

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    /** Tạo môn học; có số tiết ở khối 12 trừ khi $withLevel = false. */
    private function subject(string $code, SubjectType $type = SubjectType::Scored, bool $withLevel = true): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => $type,
        ]);

        if ($withLevel) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);
        }

        return $subject;
    }

    private function assign(Subject $subject): TeachingAssignment
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => 'GV'.$subject->code,
            'full_name' => "Giao vien {$subject->code}",
        ]);

        return TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
        ]);
    }

    private function student(string $code, ?SchoolClass $class = null): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => ($class ?? $this->class)->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function score(Student $student, Subject $subject, Semester $semester, ScoreType $type, int $seq, string $value): Score
    {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => ScoreStatus::Draft,
        ]);
    }

    public function test_bang_diem_gom_hoc_sinh_cua_lop_theo_ma_hoc_sinh(): void
    {
        $this->student('HS002');
        $this->student('HS001');
        $this->student('HS900', $this->classNamed('12A2'));

        $sheet = $this->service->build($this->assignment, $this->semester);

        $this->assertSame(['HS001', 'HS002'], $sheet->students->pluck('student_code')->all());
    }

    public function test_so_cot_thuong_xuyen_theo_so_tiet_cua_mon(): void
    {
        $sheet = $this->service->build($this->assignment, $this->semester);

        $this->assertSame(GradeCalculator::fromConfig()->regularCount(self::PERIODS), $sheet->regularColumns);
        $this->assertTrue($sheet->scorable);
    }

    public function test_diem_da_co_nam_dung_o_va_o_trong_la_null(): void
    {
        $student = $this->student('HS001');
        $score = $this->score($student, $this->math, $this->semester, ScoreType::Regular, 1, '8.00');

        $sheet = $this->service->build($this->assignment, $this->semester);

        $this->assertTrue($sheet->score($student->id, ScoreType::Regular, 1)->is($score));
        $this->assertNull($sheet->score($student->id, ScoreType::Regular, 2));
        $this->assertNull($sheet->score($student->id, ScoreType::Midterm, 1));
    }

    public function test_khong_lay_diem_cua_hoc_ky_khac_hoac_mon_khac(): void
    {
        $student = $this->student('HS001');
        $this->score($student, $this->math, $this->semester(2), ScoreType::Regular, 1, '9.00');
        $this->score($student, $this->subject('VAN'), $this->semester, ScoreType::Regular, 1, '7.00');

        $sheet = $this->service->build($this->assignment, $this->semester);

        $this->assertNull($sheet->score($student->id, ScoreType::Regular, 1));
    }

    public function test_hoc_ky_da_khoa_thi_khong_nhap_duoc(): void
    {
        $this->assertTrue($this->service->build($this->assignment, $this->semester)->isEditable());

        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->assertFalse($this->service->build($this->assignment, $this->semester->fresh())->isEditable());
    }

    public function test_mon_nhan_xet_khong_co_cot_diem_va_khong_nhap_duoc(): void
    {
        $assignment = $this->assign($this->subject('GDTC', SubjectType::Commented));

        $sheet = $this->service->build($assignment, $this->semester);

        $this->assertFalse($sheet->scorable);
        $this->assertSame(0, $sheet->regularColumns);
        $this->assertFalse($sheet->isEditable());
    }

    public function test_mon_khong_co_o_khoi_cua_lop_khong_nhap_duoc(): void
    {
        $assignment = $this->assign($this->subject('NGHE', SubjectType::Scored, withLevel: false));

        $sheet = $this->service->build($assignment, $this->semester);

        $this->assertFalse($sheet->scorable);
        $this->assertSame(0, $sheet->regularColumns);
    }

    public function test_dem_so_o_diem_nhap_tren_bang_diem(): void
    {
        $student = $this->student('HS001');
        $this->score($student, $this->math, $this->semester, ScoreType::Regular, 1, '8.00');
        $this->score($student, $this->math, $this->semester, ScoreType::Regular, 2, '7.00');
        $this->score($student, $this->math, $this->semester, ScoreType::Midterm, 1, '6.00')
            ->update(['status' => ScoreStatus::Published]);

        $sheet = $this->service->build($this->assignment, $this->semester);

        $this->assertSame(2, $sheet->draftCount());
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_bi_tu_choi(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-05',
            'end_date' => '2026-05-31',
            'is_current' => false,
        ]);
        $oldSemester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $otherYear->id,
            'number' => 1,
            'start_date' => '2025-09-05',
            'end_date' => '2026-01-15',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->build($this->assignment, $oldSemester);
    }
}
