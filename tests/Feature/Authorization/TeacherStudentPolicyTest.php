<?php

namespace Tests\Feature\Authorization;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test trực tiếp StudentPolicy::view cho giáo viên (route student.dashboard
 * không cho giáo viên đi qua EnsureRole nên không test được bằng HTTP).
 */
class TeacherStudentPolicyTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
    }

    private function teacher(string $code, ?School $school = null): Teacher
    {
        $school ??= $this->school;

        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id]);

        return Teacher::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);
    }

    private function classroom(string $name, ?Teacher $homeroom = null): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
            'homeroom_teacher_id' => $homeroom?->id,
        ]);
    }

    private function studentIn(SchoolClass $class, string $code): Student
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
            'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function assign(Teacher $teacher, SchoolClass $class): void
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'M'.$class->id,
            'name' => 'Mon '.$class->name,
        ]);

        TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);
    }

    public function test_giao_vien_co_phan_cong_day_lop_cua_hoc_sinh_xem_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $class = $this->classroom('12A1');
        $student = $this->studentIn($class, 'HS001');
        $this->assign($teacher, $class);

        $this->assertTrue($teacher->user->can('view', $student));
    }

    public function test_giao_vien_chu_nhiem_khong_co_phan_cong_van_xem_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $class = $this->classroom('12A1', $teacher);
        $student = $this->studentIn($class, 'HS001');

        $this->assertTrue($teacher->user->can('view', $student));
    }

    public function test_giao_vien_day_lop_khac_khong_xem_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $otherClass = $this->classroom('12A2');
        $this->assign($teacher, $otherClass);

        $student = $this->studentIn($this->classroom('12A1'), 'HS001');

        $this->assertFalse($teacher->user->can('view', $student));
    }

    public function test_giao_vien_truong_khac_khong_xem_duoc(): void
    {
        $outsider = $this->teacher('GV900', School::factory()->create());
        $class = $this->classroom('12A1', $outsider);
        $student = $this->studentIn($class, 'HS001');

        $this->assertFalse($outsider->user->can('view', $student));
    }
}