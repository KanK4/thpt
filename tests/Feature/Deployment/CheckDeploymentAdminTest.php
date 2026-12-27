<?php

namespace Tests\Feature\Deployment;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CheckDeploymentAdminTest extends TestCase
{
    use RefreshDatabase;

    private function runCheck(string $username, string $password): string
    {
        User::factory()->create(['username' => $username, 'password' => $password, 'role' => Role::Admin]);
        Artisan::call('deploy:check');

        return Artisan::output();
    }

    public function test_bao_khi_con_tai_khoan_va_mat_khau_mau(): void
    {
        $output = $this->runCheck('admin', 'Admin@12345');

        $this->assertStringContainsString('mat khau mau', $output);
        $this->assertStringContainsString('ten "admin"', $output);
    }

    public function test_khong_bao_khi_da_doi(): void
    {
        $output = $this->runCheck('vanphong.abc', 'mot-mat-khau-khac-123');

        $this->assertStringNotContainsString('mat khau mau', $output);
        $this->assertStringNotContainsString('ten "admin"', $output);
    }
}
