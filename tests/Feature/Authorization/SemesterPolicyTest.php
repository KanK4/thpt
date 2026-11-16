<?php

namespace Tests\Feature\Authorization;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test trực tiếp SemesterPolicy: ai được khóa và mở khóa điểm học kỳ.
 */
class SemesterPolicyTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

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

        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);
    }

    private function user(string $state, ?School $school = null): User
    {
        return User::factory()->passwordChanged()->{$state}()->create(['school_id' => ($school ?? $this->school)->id]);
    }

    public function test_admin_cung_truong_khoa_va_mo_khoa_duoc(): void
    {
        $admin = $this->user('admin');

        $this->assertTrue($admin->can('lock', $this->semester));
        $this->assertTrue($admin->can('unlock', $this->semester));
    }

    public function test_admin_truong_khac_khong_khoa_hoac_mo_khoa_duoc(): void
    {
        $outsider = $this->user('admin', School::factory()->create());

        $this->assertFalse($outsider->can('lock', $this->semester));
        $this->assertFalse($outsider->can('unlock', $this->semester));
    }

    public function test_giao_vien_hoc_sinh_phu_huynh_khong_khoa_hoac_mo_khoa_duoc(): void
    {
        foreach (['teacher', 'student', 'guardian'] as $role) {
            $user = $this->user($role);

            $this->assertFalse($user->can('lock', $this->semester), "Vai tro {$role} khong duoc khoa hoc ky");
            $this->assertFalse($user->can('unlock', $this->semester), "Vai tro {$role} khong duoc mo khoa hoc ky");
        }
    }
}
