<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeLinkTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
    }

    private function profile(string $code, ?User $student = null, ?User $guardian = null): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $student?->id,
            'parent_user_id' => $guardian?->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);
    }

    public function test_hoc_sinh_thay_nut_den_tong_quan_cua_minh(): void
    {
        $user = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $student = $this->profile('HS001', $user);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee(route('student.dashboard', $student));
    }

    public function test_phu_huynh_thay_nut_den_tong_quan_cua_con(): void
    {
        $guardian = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
        $child = $this->profile('HS001', User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]), $guardian);

        $this->actingAs($guardian)->get(route('home'))
            ->assertOk()
            ->assertSee(route('student.dashboard', $child));
    }

    public function test_hoc_sinh_chua_co_ho_so_khong_co_nut(): void
    {
        $user = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Xem trang Tổng quan');
    }

    public function test_quan_tri_khong_co_nut_tong_quan(): void
    {
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Xem trang Tổng quan');
    }
}
