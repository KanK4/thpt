<?php

namespace Tests\Feature\Authorization;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Quyền chat với Trợ lý AI (StudentPolicy::chat): chỉ chính học sinh.
 */
class StudentChatPolicyTest extends TestCase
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
        $this->studentUser = User::factory()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);
    }

    public function test_chinh_hoc_sinh_duoc_chat(): void
    {
        $this->assertTrue($this->studentUser->can('chat', $this->student));
    }

    public function test_hoc_sinh_khac_khong_duoc_chat_tren_ho_so_cua_ban(): void
    {
        $other = User::factory()->student()->create(['school_id' => $this->school->id]);

        $this->assertFalse($other->can('chat', $this->student));
    }

    public function test_phu_huynh_khong_duoc_chat_ke_ca_voi_con_minh(): void
    {
        $this->assertFalse($this->guardianUser->can('chat', $this->student));
    }

    public function test_admin_cung_truong_khong_duoc_chat(): void
    {
        $admin = User::factory()->admin()->create(['school_id' => $this->school->id]);

        $this->assertFalse($admin->can('chat', $this->student));
    }

    public function test_giao_vien_khong_duoc_chat(): void
    {
        $teacher = User::factory()->teacher()->create(['school_id' => $this->school->id]);

        $this->assertFalse($teacher->can('chat', $this->student));
    }
}