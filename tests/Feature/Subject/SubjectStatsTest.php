<?php

namespace Tests\Feature\Subject;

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
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectStatsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private Semester $hk2;

    private User $teacherUser;

    private Teacher $teacher;

    private SchoolClass $class;

    private Subject $math;

    private TeachingAssignment $assignment;

    private Student $a;

    private Student $b;

    private Student $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->hk1 = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);
        $this->hk2 = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 2,
            'start_date' => '2027-01-16',
            'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A1',
            'grade_level' => 12,
            'homeroom_teacher_id' => null,
        ]);

        $this->math = $this->subject('TOAN', 'Mon Toan Thu', SubjectType::Scored);
        SubjectLevel::forceCreate(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 35]);

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
        ]);

        $this->a = $this->studentIn('HS001');
        $this->b = $this->studentIn('HS002');
        $this->c = $this->studentIn('HS003');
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

    private function subject(string $code, string $name, SubjectType $type): Subject
    {
        return Subject::create([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'is_elective' => false,
        ]);
    }

    private function studentIn(string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $this->class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->class->academic_year_id,
        ]);

        return $student;
    }

    /** Đủ 2 TX, GK, CK cùng một giá trị nên ĐTB môn đúng bằng giá trị đó. */
    private function give(Student $student, Semester $semester, string $value, ScoreStatus $status = ScoreStatus::Published): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            $this->score($student, $semester, $type, $seq, $value, $status);
        }
    }

    private function score(Student $student, Semester $semester, ScoreType $type, int $seq, string $value, ScoreStatus $status): void
    {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $this->math->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    private function url(TeachingAssignment $assignment, Semester $semester): string
    {
        return route('teacher.subject.stats', ['assignment' => $assignment->id, 'semester' => $semester->id]);
    }

    public function test_thong_ke_mon_tinh_diem_chi_dung_diem_da_cong_bo(): void
    {
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->b, $this->hk1, '4.00');
        $this->give($this->c, $this->hk1, '6.00');
        // Điểm nháp rất thấp của em A phải bị bỏ qua.
        $this->score($this->a, $this->hk1, ScoreType::Regular, 3, '0.00', ScoreStatus::Draft);

        $response = $this->actingAs($this->teacherUser)->get($this->url($this->assignment, $this->hk1));

        $response->assertOk()
            ->assertSee('Mon Toan Thu')
            ->assertSee('6,0')
            ->assertSee('Dưới 5,0')
            ->assertSee('Hoc sinh HS002')
            ->assertDontSee('Hoc sinh HS001')
            ->assertSee('Từ 8,0 trở lên');
    }

    public function test_canh_bao_diem_giam_so_voi_hoc_ky_truoc(): void
    {
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->a, $this->hk2, '6.50');
        $this->give($this->b, $this->hk1, '4.00');
        $this->give($this->b, $this->hk2, '4.00');

        $this->actingAs($this->teacherUser)
            ->get($this->url($this->assignment, $this->hk2))
            ->assertOk()
            ->assertSee('Điểm giảm')
            ->assertSee('Dưới mức đạt')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Học kỳ 1');
    }

    public function test_mon_nhan_xet_dem_dat_chua_dat_va_chua_co(): void
    {
        $subject = $this->subject('GDTC', 'Mon The Duc', SubjectType::Commented);
        $assignment = TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
        ]);

        $this->comment($subject, $this->a, CommentOutcome::Pass, ScoreStatus::Published);
        $this->comment($subject, $this->b, CommentOutcome::Fail, ScoreStatus::Published);
        $this->comment($subject, $this->c, CommentOutcome::Pass, ScoreStatus::Draft);

        $this->actingAs($this->teacherUser)
            ->get($this->url($assignment, $this->hk1))
            ->assertOk()
            ->assertSee('Chưa có kết quả')
            ->assertSee('Hoc sinh HS002')
            ->assertDontSee('Hoc sinh HS003');
    }

    private function comment(Subject $subject, Student $student, CommentOutcome $result, ScoreStatus $status): void
    {
        CommentResult::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->hk1->id,
            'result' => $result,
            'status' => $status,
        ]);
    }

    public function test_giao_vien_khac_vai_tro_khac_va_khach_bi_chan(): void
    {
        [$other] = $this->teacher('GV002');
        $url = $this->url($this->assignment, $this->hk1);

        $this->actingAs($other)->get($url)->assertForbidden();

        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_trang_nhap_diem_co_nut_thong_ke(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.subject.stats', $this->assignment->id), false);
    }
}
