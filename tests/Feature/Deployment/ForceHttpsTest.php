<?php

namespace Tests\Feature\Deployment;

use App\Providers\AppServiceProvider;
use Tests\TestCase;

/**
 * Cấu hình app.force_https: bật thì URL sinh ra dùng https, tắt thì giữ nguyên. Không cần CSDL.
 */
class ForceHttpsTest extends TestCase
{
    private function bootProvider(): void
    {
        (new AppServiceProvider($this->app))->boot();
    }

    public function test_mac_dinh_tat_thi_url_giu_nguyen_giao_thuc(): void
    {
        config(['app.force_https' => false, 'app.url' => 'http://localhost']);

        $this->bootProvider();

        $this->assertStringStartsWith('http://', url('/thu'));
    }

    public function test_bat_force_https_thi_url_dung_https(): void
    {
        config(['app.force_https' => true, 'app.url' => 'http://localhost']);

        $this->bootProvider();

        $this->assertStringStartsWith('https://', url('/thu'));
        $this->assertStringStartsWith('https://', route('login'));
    }
}