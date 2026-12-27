<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Đánh dấu một thông báo là đã đọc. Chỉ cần đăng nhập; AnnouncementService::markRead
 * từ chối (403) nếu thông báo không dành cho người đang đăng nhập.
 */
final class NotificationReadController extends Controller
{
    public function __invoke(Request $request, Announcement $announcement, AnnouncementService $announcements): RedirectResponse
    {
        $announcements->markRead($request->user(), $announcement);

        return redirect()->route('notifications.index', array_filter(['nhom' => $request->input('nhom')]))->with('status', 'Đã đánh dấu đã đọc.');
    }
}