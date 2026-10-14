<?php

use Illuminate\Support\Facades\Route;
   use App\Services\Dashboard\DemoDashboardData;
Route::get('/', function () {
    return view('welcome');
});
   Route::get('/demo/tong-quan', function (DemoDashboardData $data) {
       return view('student.dashboard', ['d' => $data->get()]);
   })->name('demo.dashboard');