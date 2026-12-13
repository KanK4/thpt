<?php

namespace App\Http\Controllers;

use App\Services\Announcements\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class NotificationReadAllController
{
    public function __invoke(Request $request, AnnouncementService $announcements): RedirectResponse
    {
        $announcements->markAllRead($request->user());

        return redirect()->route('notifications.index')->with('status', 'Đã đánh dấu tất cả là đã đọc.');
    }
}