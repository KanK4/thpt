<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Student;
use App\Services\Announcements\AnnouncementService;
use App\Services\Announcements\NotificationGroup;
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

        $items = $announcements->list($user, 100);

        // Chia nhóm: đếm tin chưa đọc từng nhóm, rồi lọc theo ?nhom=
        $groupLabels = NotificationGroup::labelsFor($user->role);
        $groupUnread = [];
        foreach ($items as $item) {
            if (! $item->isRead()) {
                $key = NotificationGroup::of($item);
                $groupUnread[$key] = ($groupUnread[$key] ?? 0) + 1;
            }
        }
        $group = (string) $request->query('nhom', '');
        $group = isset($groupLabels[$group]) ? $group : '';
        if ($group !== '') {
            $items = array_values(array_filter($items, fn ($item) => NotificationGroup::of($item) === $group));
        }

        // Phụ huynh nhiều con: xác định mỗi thông báo thuộc con nào.
        $childFor = [];
        if ($user->hasRole(Role::Guardian)) {
            $kids = Student::query()->where('parent_user_id', $user->id)->orderBy('student_code')
                ->with(['classStudents' => fn ($q) => $q->whereNull('left_at')])->get();
            if ($kids->count() > 1) {
                foreach ($items as $item) {
                    $matches = $item->studentId !== null
                        ? $kids->where('id', $item->studentId)
                        : ($item->classId === null ? collect()
                            : $kids->filter(fn (Student $k) => $k->classStudents->contains('class_id', $item->classId)));
                    if ($matches->isNotEmpty()) {
                        $childFor[$item->announcementId] = $matches->values()->all();
                    }
                }
            }
        }

        return view('notifications.index', [
            'childFor' => $childFor,
            'group' => $group,
            'groupLabels' => $groupLabels,
            'groupUnread' => $groupUnread,
            'layout' => match ($user->role) {
                Role::Student, Role::Guardian => 'layouts.student',
                Role::Teacher => 'layouts.teacher',
                Role::Admin => 'layouts.admin',
            },
            'student' => $student,
            'items' => $items,
            'd' => $student === null ? null : $dashboard->build($student),
        ]);
    }
}