<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Services\Announcements\AdminAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/** Gửi thông báo của quản trị trường và xem lịch sử đã gửi. Nghiệp vụ và quyền ở AdminAnnouncementService. */
final class AnnouncementController extends Controller
{
    public function __construct(private readonly AdminAnnouncementService $service) {}

    public function create(Request $request): View
    {
        $schoolId = $request->user()->school_id;

        return view('admin.announcements.create', [
            'classes' => $this->service->classes($schoolId),
            'counts' => $this->service->counts($schoolId),
            'sent' => $this->service->sent($schoolId),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $user = $request->user();

        try {
            $count = $this->service->send(
                $user,
                $user->school,
                $request->string('audience')->toString(),
                $request->filled('class_id') ? $request->integer('class_id') : null,
                trim($request->string('title')->toString()),
                trim($request->string('body')->toString()),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['class_id' => $e->getMessage()]);
        }

        if ($count === 0) {
            return back()->withInput()->withErrors(['audience' => 'Nhóm này hiện chưa có tài khoản nào đang hoạt động để nhận thông báo.']);
        }

        return redirect()->route('admin.announcements.create')->with('status', "Đã gửi thông báo tới {$count} tài khoản.");
    }
}
