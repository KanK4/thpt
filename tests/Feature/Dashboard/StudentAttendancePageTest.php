<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang Chuyên cần của học sinh / phụ huynh: quyền xem, tổng theo tháng, lọc theo loại. */
class StudentAttendancePageTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01');
        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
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

        foreach (['2026-10-05' => [AttendanceStatus::Excused, 'Om sot'], '2026-11-09' => [AttendanceStatus::Late, 'Hong xe']] as $date => [$status, $note]) {
            Attendance::create([
                'school_id' => $this->school->id, 'class_id' => $class->id, 'student_id' => $this->student->id,
                'attendance_date' => $date, 'status' => $status, 'note' => $note, 'recorded_by' => $this->guardianUser->id,
            ]);
        }
    }

    private function url(array $query = []): string
    {
        return route('student.attendance', ['student' => $this->student] + $query);
    }

    public function test_student_and_guardian_see_history_and_monthly_totals(): void
    {
        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->actingAs($user)->get($this->url())
                ->assertOk()
                ->assertSeeInOrder(['Tháng 11/2026', 'Tháng 10/2026'])
                ->assertSee('Om sot')
                ->assertSee('Hong xe');
        }
    }

    public function test_filter_by_type_only_affects_the_list(): void
    {
        $this->actingAs($this->studentUser)->get($this->url(['type' => 'late']))
            ->assertOk()
            ->assertSee('Hong xe')
            ->assertDontSee('Om sot')
            ->assertSee('Tháng 10/2026');
    }

    public function test_other_student_is_forbidden(): void
    {
        $other = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->actingAs($other)->get($this->url())->assertForbidden();
    }
}
