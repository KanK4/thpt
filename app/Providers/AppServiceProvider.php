<?php

namespace App\Providers;

use App\Services\Ai\AiClient;
use App\Services\Ai\GeminiClient;
use App\Support\SchoolBrand;
use Illuminate\Http\Middleware\TrustProxies;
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

        // Tên và ảnh trường cho mọi khung giao diện.
        View::composer(['layouts.*', 'auth.login', 'home', 'errors.403'], function ($view) {
            $school = SchoolBrand::school();

            $view->with('tenTruong', SchoolBrand::name($school));
            $view->with('logoTruong', SchoolBrand::logoUrl($school));
        });
    }
}