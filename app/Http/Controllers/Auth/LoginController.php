<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        );

        if (! $result->succeeded()) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => $result->error]);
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
