<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Giới hạn thao tác đếm riêng từng route, và quản trị sửa riêng họ tên vẫn lưu được. */
class ProfileFixTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->passwordChanged()->admin()->create([
            'school_id' => School::factory()->create()->id,
            'username' => 'admin',
            'password' => 'MatKhau@12345',
        ]);
    }

    public function test_thao_tac_anh_khong_lam_khoa_doi_ten(): void
    {
        $this->actingAs($this->admin());

        for ($i = 0; $i < 8; $i++) {
            $this->delete(route('profile.avatar.destroy'))->assertRedirect();
        }

        $this->put(route('profile.username.update'), [
            'full_name' => 'Ten Moi',
            'username' => 'admin',
            'confirm_password' => 'MatKhau@12345',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_sua_rieng_ho_ten_voi_ten_dang_nhap_ngan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('profile.username.update'), [
            'full_name' => 'Ten Moi',
            'username' => 'admin',
            'confirm_password' => 'MatKhau@12345',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Ten Moi', $admin->fresh()->full_name);
    }

    public function test_doi_sang_ten_dang_nhap_ngan_van_bi_tu_choi(): void
    {
        $this->actingAs($this->admin())->put(route('profile.username.update'), [
            'username' => 'abc',
            'confirm_password' => 'MatKhau@12345',
        ])->assertSessionHasErrorsIn('username', 'username');
    }
}
