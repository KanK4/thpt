<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
                return User::factory()->passwordChanged()->create(array_merge(['username' => 'HS001', 'password' => 'mat-khau-dung'], $attributes));
    }

    private function login(string $username, string $password)
    {
        return $this->from('/login')->post('/login', ['username' => $username, 'password' => $password]);
    }

    public function test_trang_dang_nhap_hien_ra(): void
    {
        $this->get('/login')->assertOk()->assertSee('Đăng nhập');
    }

    public function test_khach_vao_trang_chu_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_dang_nhap_dung_thi_vao_trang_chu(): void
    {
        $user = $this->user();

        $this->login('HS001', 'mat-khau-dung')->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk()->assertSee($user->full_name);
    }

    public function test_sai_mat_khau_khong_dang_nhap_va_tang_bo_dem(): void
    {
        $user = $this->user();

        $this->login('HS001', 'sai')->assertSessionHasErrors(['username' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);
    }

    public function test_ten_dang_nhap_khong_ton_tai_bao_cung_thong_diep(): void
    {
        $this->login('khong-co', 'bat-ky')->assertSessionHasErrors(['username' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_sai_du_so_lan_thi_khoa_tam_ke_ca_khi_nhap_dung_mat_khau(): void
    {
        $user = $this->user();

        for ($i = 0; $i < config('security.max_login_attempts'); $i++) {
            $this->login('HS001', 'sai');
        }

        $this->assertTrue($user->fresh()->isLocked());

        $this->login('HS001', 'mat-khau-dung')->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertStringContainsString('tạm khóa', session('errors')->first('username'));
    }

    public function test_het_thoi_gian_khoa_thi_dang_nhap_lai_duoc(): void
    {
        $this->user();

        for ($i = 0; $i < config('security.max_login_attempts'); $i++) {
            $this->login('HS001', 'sai');
        }

        $this->travel(config('security.lock_minutes') + 1)->minutes();

        $this->login('HS001', 'mat-khau-dung')->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_dang_nhap_thanh_cong_xoa_bo_dem_sai(): void
    {
        $user = $this->user();

        $this->login('HS001', 'sai');
        $this->login('HS001', 'sai');
        $this->login('HS001', 'mat-khau-dung');

        $fresh = $user->fresh();
        $this->assertSame(0, $fresh->failed_login_attempts);
        $this->assertNotNull($fresh->last_login_at);
    }

    public function test_tai_khoan_bi_vo_hieu_hoa_khong_dang_nhap_duoc(): void
    {
        $user = $this->user(['is_active' => false]);

        $this->login('HS001', 'mat-khau-dung')->assertSessionHasErrors(['username' => LoginService::GENERIC_ERROR]);

        $this->assertGuest();
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
    }

    public function test_dang_xuat(): void
    {
        $this->actingAs($this->user());

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_gioi_han_toc_do_dang_nhap(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['username' => 'nguoi-la', 'password' => 'x']);
        }

        $this->post('/login', ['username' => 'nguoi-la', 'password' => 'x'])->assertStatus(429);
        // Người khác cùng mạng vẫn đăng nhập được
        $this->post('/login', ['username' => 'nguoi-khac', 'password' => 'x'])->assertStatus(302);
    }

    public function test_tran_chung_cho_mot_dia_chi_ip(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->post('/login', ['username' => "nguoi-la-$i", 'password' => 'x']);
        }

        $this->post('/login', ['username' => 'nguoi-la-61', 'password' => 'x'])->assertStatus(429);
    }
}
