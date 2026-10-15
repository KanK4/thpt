<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Trang chủ tạm sau đăng nhập: đưa học sinh/phụ huynh tới Tổng quan của đúng hồ sơ mình. */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            default => null,
        };

        return view('home', ['user' => $user, 'student' => $student]);
    }
}
