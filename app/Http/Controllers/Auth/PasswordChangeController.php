<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\Auth\PasswordChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request, PasswordChangeService $service): RedirectResponse
    {
        $service->change($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
