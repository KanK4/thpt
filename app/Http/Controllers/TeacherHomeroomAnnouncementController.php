<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Services\Homeroom\HomeroomAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * GVCN soạn và gửi thông báo cho lớp chủ nhiệm. Vai trò do route (EnsureRole), quyền trên từng lớp
 * do can:manageHomeroom,schoolClass; HomeroomAnnouncementService kiểm lại quyền khi gửi.
 */
final class TeacherHomeroomAnnouncementController extends Controller
{
    public function __construct(private readonly HomeroomAnnouncementService $service) {}

    public function create(Request $request, SchoolClass $schoolClass): View
    {
        return view('teacher.homeroom.announce', [
            'class' => $schoolClass,
            'counts' => $this->service->audienceCounts($schoolClass),
            'sent' => $this->service->sent($schoolClass, $request->user()),
        ]);
    }

    public function store(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(HomeroomAnnouncementService::AUDIENCES)],
        ], [], [
            'title' => 'Tiêu đề',
            'body' => 'Nội dung',
            'audience' => 'Đối tượng nhận',
        ]);

        $count = $this->service->send($schoolClass, $request->user(), $data['title'], $data['body'], $data['audience']);

        if ($count === 0) {
            return back()->withInput()->withErrors(['audience' => 'Nhóm đã chọn chưa có tài khoản nào để nhận thông báo.']);
        }

        return redirect()
            ->route('teacher.homeroom.announce', $schoolClass)
            ->with('status', "Đã gửi thông báo cho {$count} tài khoản.");
    }
}
