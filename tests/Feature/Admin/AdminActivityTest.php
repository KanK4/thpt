<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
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
 * Việc 8: nhật ký hoạt động.
 */
class AdminActivityTest extends TestCase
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

    public function test_admin_filters_logs_of_own_school_only(): void
    {
        $other = School::factory()->create();
        foreach ([[$this->school->id, 'class.changed', 'dong-cua-truong'], [$this->school->id, 'timetable.copied', 'dong-bi-loc'], [$other->id, 'class.changed', 'dong-truong-khac']] as [$school, $action, $mark]) {
            ActivityLog::query()->create(['school_id' => $school, 'user_id' => $this->admin->id, 'action' => $action, 'subject_type' => 'class', 'subject_id' => 1, 'details' => ['ghi_chu' => $mark]]);
        }

        $this->actingAs($this->admin)->get(route('admin.activity.index', ['action' => 'class.changed']))
            ->assertOk()->assertSee('dong-cua-truong')->assertDontSee('dong-bi-loc')->assertDontSee('dong-truong-khac');
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs($this->gv1->user)->get(route('admin.activity.index'))->assertForbidden();
    }

    public function test_filters_by_user_and_date_range(): void
    {
        $other = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        foreach ([[$this->admin->id, '2026-10-10 08:00', 'dong-dung'], [$this->admin->id, '2026-09-01 08:00', 'dong-qua-cu'], [$other->id, '2026-10-10 09:00', 'dong-nguoi-khac']] as [$user, $at, $mark]) {
            ActivityLog::query()->forceCreate(['school_id' => $this->school->id, 'user_id' => $user, 'action' => 'class.changed', 'details' => ['reason' => $mark], 'created_at' => $at]);
        }

        $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => $this->admin->id, 'from' => '2026-10-10', 'to' => '2026-10-10']))
            ->assertOk()->assertSee('dong-dung')->assertDontSee('dong-qua-cu')->assertDontSee('dong-nguoi-khac');
    }

    public function test_details_are_readable_and_every_action_has_a_name(): void
    {
        ActivityLog::query()->create(['school_id' => $this->school->id, 'user_id' => $this->admin->id, 'action' => 'conduct_published', 'details' => ['class_id' => $this->a1->id, 'day' => 2, 'subject_id' => $this->toan->id]]);

        $this->actingAs($this->admin)->get(route('admin.activity.index', ['action' => 'conduct_published']))
            ->assertOk()->assertSee('Công bố đánh giá rèn luyện')->assertSeeInOrder(['Lớp', '12A1', 'Thứ Ba', 'Toán'])->assertDontSee('class_id');
    }
}
