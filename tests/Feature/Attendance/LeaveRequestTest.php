<?php

namespace Tests\Feature\Attendance;

use App\Enums\LeaveStatus;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\LeaveRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đơn xin nghỉ: phụ huynh gửi và rút, GVCN duyệt, người khác bị chặn. */
class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;

    private User $guardian;

    private User $teacherUser;

    private Student $student;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01 08:00');
        $school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $school->id]);
        $this->guardian = User::factory()->passwordChanged()->guardian()->create(['school_id' => $school->id]);
        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id]);
        $teacher = Teacher::forceCreate([
            'school_id' => $school->id, 'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien',
        ]);
        $this->student = Student::create([
            'school_id' => $school->id, 'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardian->id, 'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001', 'date_of_birth' => '2009-01-01',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'name' => '12A2', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
        ClassStudent::create(['class_id' => $this->class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id]);
    }

    private function send(array $data = [])
    {
        return $this->actingAs($this->guardian)->post(route('student.leave.store', $this->student), $data + [
            'from_date' => '2026-12-02', 'to_date' => '2026-12-03', 'reason' => 'Ve que',
        ]);
    }

    public function test_guardian_sends_and_homeroom_teacher_approves(): void
    {
        $this->send()->assertSessionHasNoErrors();
        $leave = LeaveRequest::sole();
        $this->assertSame(LeaveStatus::Pending, $leave->status);

        $this->actingAs($this->teacherUser)->get(route('teacher.homeroom.leave', $this->class))
            ->assertOk()->assertSee('Ve que')->assertSee('Đơn xin nghỉ (1)');
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.leave.decide', [$this->class, $leave]), ['decision' => 'approve', 'note' => 'Dong y'])
            ->assertSessionHasNoErrors();

        $this->assertSame(LeaveStatus::Approved, $leave->fresh()->status);
        $this->actingAs($this->studentUser)->get(route('student.leave', $this->student))
            ->assertOk()->assertSee('Đã duyệt')->assertSee('Dong y')->assertDontSee('Viết đơn mới');
    }

    public function test_invalid_dates_and_overlap_are_refused(): void
    {
        $this->send(['from_date' => '2026-11-01'])->assertSessionHasErrors('from_date');
        $this->send(['to_date' => '2026-12-01'])->assertSessionHasErrors('to_date');
        $this->send()->assertSessionHasNoErrors();
        $this->send(['from_date' => '2026-12-03', 'to_date' => '2026-12-04'])->assertSessionHasErrors('from_date');
        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_cancelled_request_cannot_be_approved(): void
    {
        $this->send();
        $leave = LeaveRequest::sole();

        $this->actingAs($this->guardian)->delete(route('student.leave.destroy', [$this->student, $leave]))->assertSessionHasNoErrors();
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.leave.decide', [$this->class, $leave]), ['decision' => 'approve'])
            ->assertSessionHasErrors('leave');

        $this->assertSame(LeaveStatus::Cancelled, $leave->fresh()->status);
    }

    public function test_only_guardian_sends_and_only_homeroom_teacher_decides(): void
    {
        $this->actingAs($this->studentUser)->post(route('student.leave.store', $this->student), [])->assertForbidden();

        $otherGuardian = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->class->school_id]);
        $this->actingAs($otherGuardian)->get(route('student.leave', $this->student))->assertForbidden();

        $this->send();
        $otherTeacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->class->school_id]);
        $this->actingAs($otherTeacher)
            ->post(route('teacher.homeroom.leave.decide', [$this->class, LeaveRequest::sole()]), ['decision' => 'approve'])
            ->assertForbidden();
    }
}
