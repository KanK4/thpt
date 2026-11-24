<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Đổi mật khẩu là việc TỰ NGUYỆN: không tài khoản nào bị buộc đổi, kể cả khi cột cờ còn true.
 */
class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'mat-khau-cu';

    private const NEW = 'mat-khau-moi-123';

    private function user(): User
    {
        return User::factory()->create(['password' => self::OLD]);
    }

    private function change(array $overrides = [])
    {
        return $this->from(route('profile.show'))->put('/password/change', array_merge([
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ], $overrides));
    }

    public function test_khach_vao_trang_doi_mat_khau_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get('/password/change')->assertRedirect(route('login'));
    }

    public function test_tai_khoan_moi_khong_bi_buoc_doi_mat_khau(): void
    {
        $this->assertFalse($this->user()->must_change_password);
    }

    public function test_tai_khoan_con_co_co_cu_van_vao_thang_trang_chu(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/')->assertOk();
    }

    public function test_doi_mat_khau_dung_thi_luu_mat_khau_moi(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->change()->assertRedirect(route('profile.show'))->assertSessionHas('status', 'Đã đổi mật khẩu.');

        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
    }

    public function test_doi_mat_khau_go_co_cu_neu_con(): void
    {
        $user = User::factory()->create(['password' => self::OLD, 'must_change_password' => true]);
        $this->actingAs($user);

        $this->change();

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_sai_mat_khau_hien_tai_thi_khong_doi(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->change(['current_password' => 'sai'])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_mat_khau_moi_trung_mat_khau_cu_bi_tu_choi(): void
    {
        $this->actingAs($this->user());

        $this->change(['password' => self::OLD, 'password_confirmation' => self::OLD])
            ->assertSessionHasErrors('password');
    }

    public function test_mat_khau_moi_qua_ngan_bi_tu_choi(): void
    {
        $this->actingAs($this->user());
        $short = str_repeat('a', config('security.min_password_length') - 1);

        $this->change(['password' => $short, 'password_confirmation' => $short])
            ->assertSessionHasErrors('password');
    }

    public function test_xac_nhan_mat_khau_khong_khop_bi_tu_choi(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->change(['password_confirmation' => 'khac-hoan-toan'])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $user->fresh()->password));
    }

    public function test_dang_xuat(): void
    {
        $this->actingAs($this->user());

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}