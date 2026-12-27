<?php

namespace App\Providers;

use App\Services\Ai\AiClient;
use App\Services\Ai\GeminiClient;
use App\Support\SchoolBrand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiClient::class, fn (): AiClient => GeminiClient::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Chỉ tin proxy ngược khi cấu hình khai báo (security.trusted_proxies, từ TRUSTED_PROXIES).
        $proxies = config('security.trusted_proxies');

        if (is_string($proxies) && trim($proxies) !== '') {
            TrustProxies::at(trim($proxies));
        }

        // Đăng nhập: đếm riêng từng tên trên mỗi IP, kèm trần chung cho IP (cả lớp dùng chung Wi-Fi).
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(10)->by('ten:'.$request->ip().'|'.mb_strtolower(trim((string) $request->input('username')))),
            Limit::perMinute(60)->by('ip:'.$request->ip()),
        ]);

        // Tên và ảnh trường cho mọi khung giao diện.
        View::composer(['layouts.*', 'auth.login', 'home', 'errors.403'], function ($view) {
            $school = SchoolBrand::school();

            $view->with('tenTruong', SchoolBrand::name($school));
            $view->with('logoTruong', SchoolBrand::logoUrl($school));
        });
    }
}