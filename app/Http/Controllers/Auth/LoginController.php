<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login): RedirectResponse
    {
        $result = $login->attempt(
            trim((string) $request->input('username')),
            (string) $request->input('password'),
            (string) $request->ip(),
            (string) $request->cookie('thiet_bi_qt'),
        );

        if (! $result->succeeded()) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => $result->error]);
        }

        if ($result->user->role === Role::Admin) {
            // Ghi nhớ thiết bị quản trị 180 ngày (cookie được Laravel mã hóa)
            Cookie::queue('thiet_bi_qt', $login->deviceToken($result->user), 60 * 24 * 180);
        }

        Auth::login($result->user);
        $request->session()->regenerate(); // chống tấn công cố định phiên

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
