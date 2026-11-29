<?php

namespace Tests\Feature\Deployment;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Cấu hình security.trusted_proxies: không khai báo thì không tin proxy, khai báo thì tin đúng nguồn.
 * Trạng thái tin proxy là static nên phải đặt lại trước và sau mỗi test. Không cần CSDL.
 */
class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->resetProxyState();
    }

    protected function tearDown(): void
    {
        $this->resetProxyState();

        parent::tearDown();
    }

    private function resetProxyState(): void
    {
        TrustProxies::at([]);
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
    }

    /** Yêu cầu từ $remote kèm X-Forwarded-Proto: https có được coi là https không. */
    private function isSecure(?string $configured, string $remote): bool
    {
        $this->resetProxyState();

        config(['security.trusted_proxies' => $configured]);
        (new AppServiceProvider($this->app))->boot();

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => $remote,
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        (new TrustProxies())->handle($request, fn () => response('ok'));

        return $request->isSecure();
    }

    public function test_khong_khai_bao_thi_khong_tin_proxy_nao(): void
    {
        $this->assertFalse($this->isSecure(null, '10.0.0.5'));
        $this->assertFalse($this->isSecure('', '10.0.0.5'));
    }

    public function test_dau_sao_thi_tin_moi_proxy(): void
    {
        $this->assertTrue($this->isSecure('*', '10.0.0.5'));
    }

    public function test_danh_sach_ip_chi_tin_dung_nguon(): void
    {
        $this->assertTrue($this->isSecure('10.0.0.5, 10.0.0.6', '10.0.0.5'));
        $this->assertFalse($this->isSecure('10.0.0.5, 10.0.0.6', '10.9.9.9'));
    }
}