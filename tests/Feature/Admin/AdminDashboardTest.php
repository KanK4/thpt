<?php

namespace Tests\Feature\Admin;

use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Việc 3: trang Tổng quan quản trị và menu thanh bên.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
    }

    public function test_khach_phai_dang_nhap(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_giao_vien_khong_vao_duoc(): void
    {
        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->actingAs($teacher)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_quan_tri_thay_trang_tong_quan_va_menu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Menu quản trị')
            ->assertSee(route('admin.semesters.index'), false)
            ->assertSee(route('admin.ai.index'), false)
            ->assertSee('Việc cần chú ý');
    }

    public function test_dem_dung_theo_truong_va_bao_hoc_sinh_chua_co_phu_huynh(): void
    {
        $other = School::factory()->create();

        Student::create(['school_id' => $this->school->id, 'student_code' => 'A1', 'full_name' => 'Hoc sinh A1', 'date_of_birth' => '2008-03-15']);
        Student::create(['school_id' => $other->id, 'student_code' => 'B1', 'full_name' => 'Hoc sinh B1', 'date_of_birth' => '2008-03-15']);

        $teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id, 'username' => 'GV01']);
        Teacher::create(['school_id' => $this->school->id, 'user_id' => $teacherUser->id, 'teacher_code' => '01', 'full_name' => 'Giao vien 01']);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertSee('1 học sinh chưa có tài khoản phụ huynh');
        $response->assertViewHas('d', fn (array $d): bool => $d['students'] === 1 && $d['teachers'] === 1 && $d['missingParents'] === 1);
    }

    public function test_trang_chu_cua_quan_tri_co_loi_tat_toi_tong_quan(): void
    {
        $this->actingAs($this->admin)->get(route('home'))->assertOk()->assertSee(route('admin.dashboard'), false);
    }
}
