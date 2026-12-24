<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CommentOutcome;
use App\Enums\ConductLevel;
use App\Enums\ScoreStatus;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\ConductRating;
use App\Models\HomeroomComment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang Kết quả và nhận xét: quyền xem và chỉ công khai khi rèn luyện đã chốt. */
class StudentResultTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private User $studentUser;

    private User $guardianUser;

    private User $teacher;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
        $this->teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id, 'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id, 'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001', 'date_of_birth' => '2009-01-01',
        ]);
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A2', 'grade_level' => 12,
        ]);
        ClassStudent::create(['class_id' => $class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id]);

        $subject = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'TD', 'name' => 'Mon the duc', 'type' => SubjectType::Commented,
        ]);
        $keys = [
            'school_id' => $this->school->id, 'student_id' => $this->student->id,
            'subject_id' => $subject->id, 'semester_id' => $this->semester->id,
        ];
        SubjectComment::forceCreate($keys + ['content' => 'Nhan xet mon rieng', 'written_by' => $this->teacher->id]);
        CommentResult::forceCreate($keys + [
            'result' => CommentOutcome::Pass, 'status' => ScoreStatus::Published, 'entered_by' => $this->teacher->id,
        ]);
        HomeroomComment::forceCreate([
            'school_id' => $this->school->id, 'student_id' => $this->student->id,
            'semester_id' => $this->semester->id, 'content' => 'Nhan xet chu nhiem rieng',
            'written_by' => $this->teacher->id,
        ]);
    }

    private function rating(bool $published): void
    {
        ConductRating::forceCreate([
            'school_id' => $this->school->id, 'student_id' => $this->student->id,
            'semester_id' => $this->semester->id, 'level' => ConductLevel::Kha,
            'rated_by' => $this->teacher->id, 'published_at' => $published ? now() : null,
        ]);
    }

    private function url(): string
    {
        return route('student.results', $this->student);
    }

    public function test_published_results_are_visible_to_student_and_guardian(): void
    {
        $this->rating(true);

        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->actingAs($user)->get($this->url())
                ->assertOk()
                ->assertSee('Nhan xet chu nhiem rieng')
                ->assertSee('Nhan xet mon rieng')
                ->assertSee($this->teacher->full_name)
                ->assertSee('Khá')
                ->assertSee('Chưa đủ môn để xếp loại');
        }
    }

    public function test_nothing_is_shown_before_conduct_is_published(): void
    {
        $this->rating(false);

        $this->actingAs($this->studentUser)->get($this->url())
            ->assertOk()
            ->assertSee('Chưa công bố kết quả')
            ->assertDontSee('Nhan xet chu nhiem rieng')
            ->assertDontSee('Nhan xet mon rieng');
    }

    public function test_other_students_and_teachers_are_forbidden(): void
    {
        $other = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($this->teacher)->get($this->url())->assertForbidden();
    }

    public function test_menu_links_to_the_page(): void
    {
        $this->actingAs($this->studentUser)->get(route('student.analysis', $this->student))
            ->assertOk()
            ->assertSee($this->url(), false);
    }
}
