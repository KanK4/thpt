<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Proxy ngược được tin do AppServiceProvider đặt từ config('security.trusted_proxies'),
        // vì ở đây config chưa nạp nên không đọc được khi đã config:cache.

        // Mỗi route một bộ đếm giới hạn riêng (xem ThrottlePerRoute).
        $middleware->alias(['throttle' => \App\Http\Middleware\ThrottlePerRoute::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();