<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetAdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_dat_lai_mat_khau_quan_tri(): void
    {
        $admin = User::factory()->passwordChanged()->create(['username' => 'admin', 'role' => Role::Admin]);

        $this->artisan('admin:reset-password')
            ->expectsQuestion('Mật khẩu mới cho admin (bỏ trống để tạo ngẫu nhiên)', 'mat-khau-moi-123')
            ->expectsQuestion('Nhập lại mật khẩu', 'mat-khau-moi-123')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('mat-khau-moi-123', $admin->fresh()->password));
    }

    public function test_khong_dat_lai_cho_tai_khoan_khong_phai_quan_tri(): void
    {
        User::factory()->create(['username' => 'admin', 'role' => Role::Admin]);
        User::factory()->create(['username' => 'GV001', 'role' => Role::Teacher]);

        $this->artisan('admin:reset-password GV001')->assertFailed();
    }
}
