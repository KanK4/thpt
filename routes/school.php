<?php

use App\Http\Controllers\SchoolProfileController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Ảnh trường hiện cả ở trang đăng nhập nên không yêu cầu đăng nhập.
Route::get('/truong/anh', [SchoolProfileController::class, 'logo'])->name('school.logo');

Route::middleware('auth')->group(function () {
    Route::middleware(EnsureRole::class.':admin')->group(function () {
        Route::get('/truong', [SchoolProfileController::class, 'edit'])->name('admin.school.edit');
        Route::delete('/truong/anh', [SchoolProfileController::class, 'destroyLogo'])->middleware('throttle:10,1')->name('school.logo.destroy');
        Route::put('/truong', [SchoolProfileController::class, 'update'])->middleware('throttle:10,1')->name('school.update');
        Route::post('/truong/anh', [SchoolProfileController::class, 'storeLogo'])->middleware('throttle:10,1')->name('school.logo.store');
    });
});
