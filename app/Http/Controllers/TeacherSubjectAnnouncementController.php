<?php

namespace App\Http\Controllers;

use App\Models\TeachingAssignment;
use App\Services\Subject\SubjectAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Giáo viên bộ môn soạn và gửi thông báo cho lớp mình dạy. Vai trò do route (EnsureRole), quyền trên phân công
 * do can:view,assignment; SubjectAnnouncementService kiểm lại quyền khi gửi.
 */
final class TeacherSubjectAnnouncementController extends Controller
{
    public function __construct(private readonly SubjectAnnouncementService $service) {}

    public function create(Request $request, TeachingAssignment $assignment): View
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        return view('teacher.subject.announce', [
            'assignment' => $assignment,
            'class' => $assignment->schoolClass,
            'subject' => $assignment->subject,
            'counts' => $this->service->audienceCounts($assignment),
            'sent' => $this->service->sent($assignment, $request->user()),
        ]);
    }

    public function store(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(SubjectAnnouncementService::AUDIENCES)],
        ], [], [
            'title' => 'Tiêu đề',
            'body' => 'Nội dung',
            'audience' => 'Đối tượng nhận',
        ]);

        $assignment->loadMissing(['schoolClass', 'subject']);

        $count = $this->service->send($assignment, $request->user(), $data['title'], $data['body'], $data['audience']);

        if ($count === 0) {
            return back()->withInput()->withErrors(['audience' => 'Nhóm đã chọn chưa có tài khoản nào để nhận thông báo.']);
        }

        return redirect()
            ->route('teacher.subject.announce', $assignment)
            ->with('status', "Đã gửi thông báo cho {$count} tài khoản.");
    }
}
