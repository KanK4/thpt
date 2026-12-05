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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Thẻ 11 nhóm 4: giao diện giáo viên dùng bộ thiết kế chung, ô tìm học sinh, số ô trống mỗi cột.
 */
class TeacherScoreSheetViewTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private Teacher $teacher;

    private TeachingAssignment $assignment;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->year = $this->academicYear('2026-2027', '2026-09-05', '2027-05-31', true);
        $this->semester = $this->semesterOf($this->year, 1, '2026-09-05', '2027-01-15');

        $this->class = $this->classNamed('12A1', $this->year);
        $this->math = $this->subject('TOAN');

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->assignment = $this->assign($this->teacher, $this->class, $this->math);

        $this->student = $this->student('HS001', $this->class, $this->year);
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

    private function classNamed(string $name, AcademicYear $year, int $gradeLevel = 12): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $name,
            'grade_level' => $gradeLevel,
        ]);
    }

    private function subject(string $code): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);

        SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);

        return $subject;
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

    private function student(string $code, SchoolClass $class, AcademicYear $year): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
        ]);

        return $student;
    }

    private function scoreOf(
        Student $student,
        Subject $subject,
        ScoreType $type = ScoreType::Regular,
        int $seq = 1,
        string $value = '7.00',
        ScoreStatus $status = ScoreStatus::Draft,
    ): Score {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
    }

    private function sheet(array $query = []): string
    {
        return $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $this->semester->id] + $query))
            ->assertOk()
            ->getContent();
    }

    public function test_layout_giao_vien_nap_design_css_truoc_teacher_css(): void
    {
        $content = $this->sheet();

        $design = strpos($content, 'css/design.css');

        $this->assertNotFalse($design);
        $this->assertLessThan(strpos($content, 'css/teacher.css'), $design);
    }

    public function test_tim_theo_ma_chi_hien_hoc_sinh_khop(): void
    {
        $this->student('HS002', $this->class, $this->year);

        $content = $this->sheet(['q' => 'hs002']);

        $this->assertStringContainsString('Hoc sinh HS002', $content);
        $this->assertStringNotContainsString('Hoc sinh HS001', $content);
        $this->assertStringContainsString('Tìm thấy 1 trên 2 học sinh.', $content);
    }

    public function test_tim_khong_phan_biet_dau(): void
    {
        $this->student->forceFill(['full_name' => 'Nguyễn Văn Đức'])->save();

        $this->assertStringContainsString('Nguyễn Văn Đức', $this->sheet(['q' => 'duc']));
    }

    public function test_tim_khong_thay_ai_thi_bao_0(): void
    {
        $this->assertStringContainsString('Tìm thấy 0 trên 1 học sinh.', $this->sheet(['q' => 'khongco']));
    }

    public function test_q_dang_mang_thi_bo_qua(): void
    {
        $this->assertStringContainsString('Hoc sinh HS001', $this->sheet(['q' => ['x']]));
    }

    public function test_dau_cot_hien_so_o_trong_cua_ca_lop_ke_ca_khi_dang_loc(): void
    {
        $this->student('HS002', $this->class, $this->year);
        $this->scoreOf($this->student, $this->math, ScoreType::Midterm);

        $content = $this->sheet(['q' => 'HS001']);

        $this->assertStringContainsString('1 ô trống', $content);
        $this->assertStringContainsString('2 ô trống', $content);
    }

    public function test_cot_du_diem_hien_da_du(): void
    {
        $this->scoreOf($this->student, $this->math, ScoreType::Midterm);

        $this->assertStringContainsString('Đã đủ', $this->sheet());
    }
}
