<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\Announcements\AnnouncementService;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
- Trang Thông báo của mọi vai trò. Chỉ cần đăng nhập (không EnsureRole).
- Học sinh và phụ huynh dùng layout học sinh nên cần hồ sơ học sinh (học sinh: $user->student,
- phụ huynh: $user->child); thiếu hồ sơ thì 403.
 */
final class NotificationController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, AnnouncementService $announcements): View
    {
        $user = $request->user();

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            Role::Teacher, Role::Admin => null,
        };

        abort_if($user->hasRole(Role::Student, Role::Guardian) && $student === null, 403);

        return view('notifications.index', [
            'layout' => match ($user->role) {
                Role::Student, Role::Guardian => 'layouts.student',
                Role::Teacher => 'layouts.teacher',
                Role::Admin => 'layouts.admin',
            },
            'student' => $student,
            'items' => $announcements->list($user),
            'd' => $student === null ? null : $dashboard->build($student),
        ]);
    }
}