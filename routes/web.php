<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Services\Dashboard\DemoDashboardData;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

// TẠM: xem thử giao diện Tổng quan bằng dữ liệu mẫu, chưa phân quyền. Sẽ bỏ khi có trang thật.
Route::get('/demo/tong-quan', function (DemoDashboardData $data) {
    return view('student.dashboard', ['d' => $data->get()]);
})->name('demo.dashboard');
