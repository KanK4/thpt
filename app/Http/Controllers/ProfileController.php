<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\Dashboard\DashboardService;
use App\Services\Profile\StudentCohort;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang Cá nhân của mọi vai trò: thông tin tài khoản và form đổi mật khẩu tự nguyện.
 * Chỉ cần đăng nhập (không EnsureRole). Học sinh và phụ huynh dùng layout học sinh nên cần hồ sơ học sinh
 * (học sinh: $user->student, phụ huynh: $user->child); thiếu hồ sơ thì 403.
 * Dữ liệu layout học sinh ($d) lấy từ DashboardService, không tính điểm ở đây.
 */
final class ProfileController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, StudentCohort $cohort): View
    {
        $user = $request->user();

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            Role::Teacher, Role::Admin => null,
        };

        abort_if($user->hasRole(Role::Student, Role::Guardian) && $student === null, 403);

        $d = $student === null ? null : $dashboard->build($student);

        $details = match ($user->role) {
            Role::Student => ['Mã học sinh' => $student->student_code, 'Lớp' => $d['student']['class'] ?: '—'],
            Role::Guardian => ['Học sinh' => $student->full_name, 'Mã học sinh' => $student->student_code],
            Role::Teacher => $user->teacher === null ? [] : ['Mã giáo viên' => $user->teacher->teacher_code],
            Role::Admin => [],
        };

        // Khóa học chỉ có nghĩa với học sinh và phụ huynh (khóa của con); chưa có lớp thì không hiện dòng này.
        $cohortLabel = $student === null ? null : $cohort->label($student);
        if ($cohortLabel !== null) {
            $details['Khóa học'] = $cohortLabel;
        }

        return view('profile.show', [
            'layout' => match ($user->role) {
                Role::Student, Role::Guardian => 'layouts.student',
                Role::Teacher => 'layouts.teacher',
                Role::Admin => 'layouts.admin',
            },
            'user' => $user,
            'details' => $details,
            'student' => $student,
            'd' => $d,
        ]);
    }
}