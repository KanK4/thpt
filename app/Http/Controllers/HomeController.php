<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\Teaching\TeacherOverviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Trang chủ sau đăng nhập. Giáo viên thấy trang tóm tắt (tiết dạy hôm nay, điểm nháp, lớp có học sinh dưới 5,0);
     * học sinh và phụ huynh được đưa tới Tổng quan của đúng hồ sơ mình; quản trị giữ trang tạm.
     */
    public function __invoke(Request $request, TeacherOverviewService $overview): View
    {
        $user = $request->user();

        if ($user->role === Role::Teacher && $user->teacher !== null) {
            return view('teacher.home', [
                'teacher' => $user->teacher,
                'today' => today(),
                'overview' => $overview->build($user->teacher, today()),
            ]);
        }

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            default => null,
        };

        return view('home', ['user' => $user, 'student' => $student]);
    }
}
