<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Việc 6: thời khóa biểu giáo viên.
 */
class AdminTimetableTeacherTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private Semester $hk1;

    private Semester $hk2;

    private SchoolClass $a1;

    private SchoolClass $a2;

    private Subject $toan;

    private Subject $van;

    private Teacher $gv1;

    private Teacher $gv2;

    private Period $t1;

    private Period $t2;

    private Room $p101;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        $year = AcademicYear::forceCreate(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $this->hk1 = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);
        $this->hk2 = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2, 'start_date' => '2027-01-16', 'end_date' => '2027-05-31']);
        $this->a1 = SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A1', 'grade_level' => 12]);
        $this->a2 = SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A2', 'grade_level' => 12]);
        $this->toan = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toán']);
        $this->van = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'VAN', 'name' => 'Ngữ văn']);
        $this->gv1 = $this->teacher('0123');
        $this->gv2 = $this->teacher('0124');
        $this->t1 = Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $this->t2 = Period::forceCreate(['school_id' => $this->school->id, 'number' => 2, 'start_time' => '07:50', 'end_time' => '08:35']);
        $this->p101 = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'P101']);
    }

    private function teacher(string $code): Teacher
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        return Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => 'Giao vien '.$code]);
    }

    private function assign(SchoolClass $class, Subject $subject, Teacher $teacher): TeachingAssignment
    {
        return TeachingAssignment::forceCreate(['school_id' => $this->school->id, 'class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
    }

    public function test_admin_sees_teacher_timetable_and_unscheduled_assignments(): void
    {
        $this->assign($this->a1, $this->toan, $this->gv1);
        $this->assign($this->a2, $this->van, $this->gv1);
        TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a1->id, 'subject_id' => $this->toan->id, 'teacher_id' => $this->gv1->id, 'period_id' => $this->t1->id, 'day_of_week' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.timetable.teachers.index', ['hk' => $this->hk1->id, 'gv' => $this->gv1->id]))
            ->assertOk()
            ->assertSee('Lớp 12A1')
            ->assertSee('Ngữ văn lớp 12A2');
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs($this->gv1->user)->get(route('admin.timetable.teachers.index'))->assertForbidden();
    }
}
