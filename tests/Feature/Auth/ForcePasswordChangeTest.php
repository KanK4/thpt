<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'mat-khau-cu';

    private const NEW = 'mat-khau-moi-123';

    /** Tài khoản bị buộc đổi mật khẩu (mặc định của factory). */
    private function forcedUser(): User
    {
        return User::factory()->create(['password' => self::OLD]);
    }

    private function change(array $overrides = [])
    {
        return $this->from('/password/change')->put('/password/change', array_merge([
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ], $overrides));
    }

    public function test_khach_vao_trang_doi_mat_khau_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get('/password/change')->assertRedirect(route('login'));
    }

    public function test_tai_khoan_bi_buoc_doi_mat_khau_khong_vao_duoc_trang_chu(): void
    {
        $this->actingAs($this->forcedUser());

        $this->get('/')->assertRedirect(route('password.change'));
    }

    public function test_tai_khoan_bi_buoc_van_mo_duoc_trang_doi_mat_khau_va_dang_xuat(): void
    {
        $this->actingAs($this->forcedUser());

        $this->get('/password/change')->assertOk()->assertSee('Đổi mật khẩu');
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tai_khoan_da_doi_mat_khau_vao_duoc_trang_chu(): void
    {
        $this->actingAs(User::factory()->passwordChanged()->create());

        $this->get('/')->assertOk();
    }

    public function test_doi_mat_khau_dung_thi_go_co_buoc_doi_va_vao_duoc_trang_chu(): void
    {
        $user = $this->forcedUser();
        $this->actingAs($user);

        $this->change()->assertRedirect(route('home'));

        $fresh = $user->fresh();
        $this->assertFalse($fresh->must_change_password);
        $this->assertTrue(Hash::check(self::NEW, $fresh->password));
        $this->get('/')->assertOk();
    }

    public function test_sai_mat_khau_hien_tai_thi_khong_doi(): void
    {
        $user = $this->forcedUser();
        $this->actingAs($user);

        $this->change(['current_password' => 'sai'])->assertSessionHasErrors('current_password');

        $fresh = $user->fresh();
        $this->assertTrue($fresh->must_change_password);
        $this->assertTrue(Hash::check(self::OLD, $fresh->password));
    }

    public function test_mat_khau_moi_trung_mat_khau_cu_bi_tu_choi(): void
    {
        $this->actingAs($this->forcedUser());

        $this->change(['password' => self::OLD, 'password_confirmation' => self::OLD])
            ->assertSessionHasErrors('password');
    }

    public function test_mat_khau_moi_qua_ngan_bi_tu_choi(): void
    {
        $this->actingAs($this->forcedUser());
        $short = str_repeat('a', config('security.min_password_length') - 1);

        $this->change(['password' => $short, 'password_confirmation' => $short])
            ->assertSessionHasErrors('password');
    }

    public function test_xac_nhan_mat_khau_khong_khop_bi_tu_choi(): void
    {
        $user = $this->forcedUser();
        $this->actingAs($user);

        $this->change(['password_confirmation' => 'khac-hoan-toan'])->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }
}
