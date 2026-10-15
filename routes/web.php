<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Services\Dashboard\DemoDashboardData;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    // Đổi mật khẩu và đăng xuất luôn dùng được, kể cả khi bị buộc đổi mật khẩu
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Các trang còn lại chỉ vào được sau khi đã đổi mật khẩu
    Route::middleware(EnsurePasswordChanged::class)->group(function () {
        Route::get('/', HomeController::class)->name('home');
    });
});

// TẠM: xem thử giao diện Tổng quan bằng dữ liệu mẫu, chưa phân quyền. Sẽ bỏ khi có trang thật.
Route::get('/demo/tong-quan', function (DemoDashboardData $data) {
    return view('student.dashboard', ['d' => $data->get()]);
})->name('demo.dashboard');
