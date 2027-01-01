<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Giới hạn số lần thao tác đếm RIÊNG cho từng route.
 * Mặc định của Laravel gộp mọi "throttle:x,y" của một người dùng vào chung một bộ đếm,
 * nên tải ảnh vài lần là đổi mật khẩu, đổi tên đăng nhập bị chặn 429.
 */
class ThrottlePerRoute extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $route = $request->route();

        return parent::resolveRequestSignature($request)
            .'|'.($route?->getName() ?? $route?->uri());
    }
}
