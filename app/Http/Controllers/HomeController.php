<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\Teaching\TeacherOverviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Trang chủ sau đăng nhập. Giáo viên thấy trang tóm tắt (tiết dạy hôm nay, điểm nháp, lớp có học sinh dưới 5,0);
     * học sinh, phụ huynh và quản trị được chuyển thẳng tới Tổng quan của mình.
     * Trang 'home' chỉ còn dùng khi tài khoản chưa được gắn hồ sơ.
     */
    public function __invoke(Request $request, TeacherOverviewService $overview): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === Role::Teacher && $user->teacher !== null) {
            return view('teacher.home', [
                'teacher' => $user->teacher,
                'today' => today(),
                'overview' => $overview->build($user->teacher, today()),
            ]);
        }

        if ($user->role === Role::Admin) {
            return redirect()->route('admin.dashboard');
        }

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            default => null,
        };

        if ($student !== null) {
            return redirect()->route('student.dashboard', $student);
        }

        return view('home', ['user' => $user]);
    }
}
