<?php

namespace Tests\Feature\Dashboard;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mục menu "Trợ lý AI": chỉ chính học sinh thấy (phụ huynh và admin bấm vào chỉ gặp 403).
 */
class StudentMenuAiTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function page(User $user): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->get(route('student.dashboard', $this->student))->assertOk();
    }

    public function test_hoc_sinh_thay_muc_tro_ly_ai(): void
    {
        $this->page($this->studentUser)->assertSee(route('student.ai', $this->student), false);
    }

    public function test_phu_huynh_khong_thay_muc_tro_ly_ai(): void
    {
        $this->page($this->guardianUser)
            ->assertDontSee(route('student.ai', $this->student), false)
            ->assertSee('Tổng quan');
    }

    public function test_admin_khong_thay_muc_tro_ly_ai(): void
    {
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        $this->page($admin)->assertDontSee(route('student.ai', $this->student), false);
    }
}