<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Services\Auth\LoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->passwordChanged()->create(['username' => 'quantri01', 'password' => 'mat-khau-dung', 'role' => Role::Admin]);
    }

    public function test_sai_nhieu_lan_chi_chan_ip_do(): void
    {
        $this->admin();
        $login = app(LoginService::class);

        for ($i = 0; $i < config('security.max_login_attempts'); $i++) {
            $login->attempt('quantri01', 'sai', '10.0.0.1');
        }

        $this->assertFalse($login->attempt('quantri01', 'mat-khau-dung', '10.0.0.1')->succeeded());
        $this->assertTrue($login->attempt('quantri01', 'mat-khau-dung', '10.0.0.2')->succeeded());
    }

    public function test_thiet_bi_quen_van_vao_duoc_khi_ip_bi_chan(): void
    {
        $admin = $this->admin();
        $login = app(LoginService::class);

        for ($i = 0; $i < config('security.max_login_attempts'); $i++) {
            $login->attempt('quantri01', 'sai', '10.0.0.1');
        }

        $this->assertTrue($login->attempt('quantri01', 'mat-khau-dung', '10.0.0.1', $login->deviceToken($admin))->succeeded());
    }

    public function test_lenh_doi_ten_quan_tri(): void
    {
        $admin = $this->admin();

        $this->artisan('admin:rename', ['old' => 'quantri01', 'new' => 'HS-quantri'])->assertFailed();
        $this->artisan('admin:rename', ['old' => 'quantri01', 'new' => 'vanphong.abc'])->assertSuccessful();

        $this->assertSame('vanphong.abc', $admin->fresh()->username);
    }
}
