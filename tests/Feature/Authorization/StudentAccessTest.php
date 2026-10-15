<?php

namespace Tests\Feature\Authorization;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAccessTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
    }

    private function studentUser(): User
    {
        return User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
    }

    private function guardianUser(): User
    {
        return User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
    }

    private function adminUser(?School $school = null): User
    {
        return User::factory()->passwordChanged()->admin()->create(['school_id' => ($school ?? $this->school)->id]);
    }

    private function teacherUser(): User
    {
        return User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
    }

    /** Hồ sơ học sinh của một tài khoản học sinh, có thể gắn thêm tài khoản phụ huynh. */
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

    private function dashboard(Student $student): string
    {
        return route('student.dashboard', $student);
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $student = $this->profile('HS001');

        $this->get($this->dashboard($student))->assertRedirect(route('login'));
    }

    public function test_tai_khoan_chua_doi_mat_khau_bi_chuyen_sang_trang_doi_mat_khau(): void
    {
        $user = User::factory()->student()->create(['school_id' => $this->school->id]);
        $student = $this->profile('HS001', $user);

        $this->actingAs($user)->get($this->dashboard($student))->assertRedirect(route('password.change'));
    }

    public function test_hoc_sinh_xem_duoc_tong_quan_cua_chinh_minh(): void
    {
        $user = $this->studentUser();
        $student = $this->profile('HS001', $user);

        $this->actingAs($user)->get($this->dashboard($student))->assertOk();
    }

    public function test_hoc_sinh_khong_xem_duoc_tong_quan_cua_ban_khac(): void
    {
        $me = $this->studentUser();
        $this->profile('HS001', $me);
        $friend = $this->profile('HS002', $this->studentUser());

        $this->actingAs($me)->get($this->dashboard($friend))->assertForbidden();
    }

    public function test_phu_huynh_xem_duoc_tong_quan_cua_con_minh(): void
    {
        $guardian = $this->guardianUser();
        $child = $this->profile('HS001', $this->studentUser(), $guardian);

        $this->actingAs($guardian)->get($this->dashboard($child))->assertOk();
    }

    public function test_phu_huynh_khong_xem_duoc_con_cua_nguoi_khac(): void
    {
        $guardian = $this->guardianUser();
        $this->profile('HS001', $this->studentUser(), $guardian);
        $otherChild = $this->profile('HS002', $this->studentUser(), $this->guardianUser());

        $this->actingAs($guardian)->get($this->dashboard($otherChild))->assertForbidden();
    }

    public function test_quan_tri_cung_truong_xem_duoc(): void
    {
        $student = $this->profile('HS001', $this->studentUser());

        $this->actingAs($this->adminUser())->get($this->dashboard($student))->assertOk();
    }

    public function test_quan_tri_truong_khac_khong_xem_duoc(): void
    {
        $student = $this->profile('HS001', $this->studentUser());
        $otherAdmin = $this->adminUser(School::factory()->create());

        $this->actingAs($otherAdmin)->get($this->dashboard($student))->assertForbidden();
    }

    public function test_giao_vien_chua_duoc_phan_cong_khong_xem_duoc(): void
    {
        $student = $this->profile('HS001', $this->studentUser());

        $this->actingAs($this->teacherUser())->get($this->dashboard($student))->assertForbidden();
    }
}
