<?php

namespace Tests\Feature\Authorization;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test trực tiếp TeachingAssignmentPolicy: ai được mở trang nhập điểm của một phân công dạy.
 */
class TeachingAssignmentPolicyTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = $this->year(true);
        $this->class = $this->classIn($this->year, '12A1');
        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
        ]);
    }

    private function year(bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $current ? '2026-2027' : '2025-2026',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => $current,
        ]);
    }

    private function classIn(AcademicYear $year, string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $name,
            'grade_level' => 12,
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

    private function assign(Teacher $teacher, ?SchoolClass $class = null): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
        ]);
    }

    public function test_giao_vien_duoc_phan_cong_mo_duoc_trang_nhap_diem(): void
    {
        $teacher = $this->teacher('GV001');
        $assignment = $this->assign($teacher);

        $this->assertTrue($teacher->user->can('view', $assignment));
    }

    public function test_giao_vien_khac_khong_mo_duoc_phan_cong_cua_nguoi_khac(): void
    {
        $owner = $this->teacher('GV001');
        $other = $this->teacher('GV002');
        $assignment = $this->assign($owner);

        $this->assertFalse($other->user->can('view', $assignment));
    }

    public function test_giao_vien_truong_khac_khong_mo_duoc(): void
    {
        $owner = $this->teacher('GV001');
        $outsider = $this->teacher('GV900', School::factory()->create());
        $assignment = $this->assign($owner);

        $this->assertFalse($outsider->user->can('view', $assignment));
    }

    public function test_phan_cong_cua_lop_nam_hoc_cu_khong_mo_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $oldClass = $this->classIn($this->year(false), '11A1');
        $assignment = $this->assign($teacher, $oldClass);

        $this->assertFalse($teacher->user->can('view', $assignment));
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_mo_duoc(): void
    {
        $assignment = $this->assign($this->teacher('GV001'));

        foreach (['admin', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);

            $this->assertFalse($user->can('view', $assignment), "Vai tro {$role} khong duoc mo trang nhap diem");
        }
    }
}
