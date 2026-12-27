<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\Auth\PasswordChangeService;
use Illuminate\Http\RedirectResponse;

/**
 * Đổi mật khẩu tự nguyện. Form nằm ở trang Cá nhân (profile.show); đường dẫn cũ /password/change chỉ chuyển hướng về đó.
 */
class PasswordChangeController extends Controller
{
    public function edit(): RedirectResponse
    {
        return redirect()->route('profile.show');
    }

    public function update(ChangePasswordRequest $request, PasswordChangeService $service): RedirectResponse
    {
        $service->change($request->user(), $request->validated('password'), $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', 'Đã đổi mật khẩu.');
    }
}