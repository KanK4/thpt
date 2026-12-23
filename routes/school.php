<?php

use App\Http\Controllers\SchoolProfileController;
use App\Http\Middleware\EnsureRole;
use App\Models\School;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

Route::middleware('auth')->group(function () {
    Route::get('/truong/anh', [SchoolProfileController::class, 'logo'])->name('school.logo');

    Route::middleware(EnsureRole::class.':admin')->group(function () {
        Route::get('/truong', [SchoolProfileController::class, 'edit'])->name('admin.school.edit');
        Route::delete('/truong/anh', [SchoolProfileController::class, 'destroyLogo'])->middleware('throttle:10,1')->name('school.logo.destroy');
        Route::put('/truong', [SchoolProfileController::class, 'update'])->middleware('throttle:10,1')->name('school.update');
        Route::post('/truong/anh', [SchoolProfileController::class, 'storeLogo'])->middleware('throttle:10,1')->name('school.logo.store');
    });
});

// Tên và ảnh trường cho mọi khung giao diện.
View::composer(['layouts.*', 'auth.login', 'home', 'errors.403'], function ($view) {
    $school = auth()->user()?->school ?? School::where('is_active', true)->orderBy('id')->first();

    $view->with('tenTruong', $school ? preg_replace('/^Trường\s+/u', '', $school->name) : 'THPT ABC');
    $view->with('logoTruong', auth()->check() && $school?->logo_path
        ? route('school.logo', ['v' => substr(basename($school->logo_path), 0, 8)])
        : null);
});
