<?php

namespace Tests\Feature\Deployment;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Lệnh deploy:check: mã thoát, nội dung in ra, không lộ khóa. Không cần CSDL.
 */
class CheckDeploymentCommandTest extends TestCase
{
    private function productionConfig(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:abcdefghijklmnopqrstuvwxyz',
            'app.url' => 'https://truong.example.vn',
            'app.force_https' => true,
            'session.secure' => true,
            'database.connections.'.config('database.default').'.database' => 'hoc_tap_thpt_that',
            'ai.gemini.api_key' => 'khoa-bi-mat-123',
        ]);
    }

    public function test_cau_hinh_dat_thi_thoat_ma_0(): void
    {
        $this->productionConfig();

        $this->artisan('deploy:check')
            ->expectsOutputToContain('San sang chay that.')
            ->assertExitCode(0);
    }

    public function test_co_loi_thi_thoat_ma_1_va_noi_ro_loi(): void
    {
        $this->productionConfig();
        config(['app.debug' => true]);

        $this->artisan('deploy:check')
            ->expectsOutputToContain('[LOI] APP_DEBUG phai la false')
            ->expectsOutputToContain('con 1 loi')
            ->assertExitCode(1);
    }

    public function test_thieu_khoa_gemini_chi_canh_bao_va_van_thoat_ma_0(): void
    {
        $this->productionConfig();
        config(['ai.gemini.api_key' => '']);

        $this->artisan('deploy:check')
            ->expectsOutputToContain('[CANH BAO]')
            ->assertExitCode(0);
    }

    public function test_khong_in_khoa_gemini_ra_man_hinh(): void
    {
        $this->productionConfig();

        Artisan::call('deploy:check');
        $output = Artisan::output();

        $this->assertStringContainsString('Khoa Gemini da cau hinh', $output);
        $this->assertStringNotContainsString('khoa-bi-mat-123', $output);
    }

    public function test_may_phat_trien_hien_tai_khong_dat(): void
    {
        $this->artisan('deploy:check')->assertExitCode(1);
    }
}