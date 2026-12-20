<?php

namespace Tests\Feature\Homeroom;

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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeroomScoresTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private User $teacherUser;

    /** @var list<Subject> */
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);

        foreach (range(1, 6) as $i) {
            $subject = Subject::forceCreate([
                'school_id' => $this->school->id, 'code' => "M{$i}", 'name' => "Mon M{$i}", 'type' => SubjectType::Scored,
            ]);
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => 70]);
            $this->subjects[] = $subject;
        }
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

    private function student(string $code, ?string $value, ?Semester $semester = null): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
        ]);

        if ($value !== null) {
            foreach ($this->subjects as $subject) {
                Score::create([
                    'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
                    'semester_id' => ($semester ?? $this->semester)->id, 'type' => ScoreType::Midterm, 'seq' => 1,
                    'value' => $value, 'score_date' => '2026-10-01', 'status' => ScoreStatus::Published,
                ]);
            }
        }

        return $student;
    }

    private function scoresUrl(array $query = []): string
    {
        return route('teacher.homeroom.scores', ['schoolClass' => $this->class] + $query);
    }

    private function secondSemester(): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);
    }

    public function test_ma_tran_hien_diem_va_nhan_duoi_5(): void
    {
        $this->student('HS001', '8');
        $this->student('HS002', '4');

        $this->actingAs($this->teacherUser)
            ->get($this->scoresUrl())
            ->assertOk()
            ->assertSee('Bảng điểm đầy đủ lớp 12A1')
            ->assertSee('Hoc sinh HS002')
            ->assertSee('4,0')
            ->assertSee('Dưới 5,0')
            ->assertViewHas('subjects', fn (array $subjects): bool => count($subjects) === 6);
    }

    public function test_loc_mot_mon(): void
    {
        $this->student('HS001', '8');
        $id = $this->subjects[0]->id;

        $this->actingAs($this->teacherUser)
            ->get($this->scoresUrl(['subject' => $id]))
            ->assertOk()
            ->assertViewHas('subjectId', $id)
            ->assertSee('<th scope="col">Mon M1</th>', false)
            ->assertDontSee('<th scope="col">Mon M2</th>', false);
    }

    public function test_ca_nam_tinh_he_so_hai_cho_hoc_ky_2(): void
    {
        $second = $this->secondSemester();
        $student = $this->student('HS001', '6');

        foreach ($this->subjects as $subject) {
            Score::create([
                'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
                'semester_id' => $second->id, 'type' => ScoreType::Midterm, 'seq' => 1,
                'value' => '9', 'score_date' => '2027-03-01', 'status' => ScoreStatus::Published,
            ]);
        }

        $this->actingAs($this->teacherUser)
            ->get($this->scoresUrl(['period' => 'year']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => $rows[0]['overall'] === '8.0');
    }

    public function test_hoc_ky_nam_truoc_khong_lam_loi_trang(): void
    {
        $old = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $old->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);
        $this->student('HS001', '8');

        $this->actingAs($this->teacherUser)->get(route('teacher.homeroom.show', $this->class))->assertOk();
        $this->actingAs($this->teacherUser)->get($this->scoresUrl())->assertOk();
    }

    public function test_giao_vien_khong_chu_nhiem_bi_403(): void
    {
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->scoresUrl())->assertForbidden();
    }
}
