<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Trang chủ tạm sau đăng nhập. Sẽ chuyển hướng theo vai trò khi có giao diện từng vai trò. */
    public function __invoke(Request $request): View
    {
        return view('home', ['user' => $request->user()]);
    }
}
