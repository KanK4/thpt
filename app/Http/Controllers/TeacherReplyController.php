<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\Student;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Giáo viên trả lời tin nhắn của học sinh hoặc phụ huynh. Chỉ người nhận tin gốc được trả lời. */
final class TeacherReplyController extends Controller
{
    public const FROM_GUARDIAN = 'Tin nhắn phụ huynh: ';

    public const FROM_STUDENT = 'Tin nhắn học sinh: ';

    public const FROM_TEACHER = 'Giáo viên trả lời: ';

    public function __invoke(Request $request, Announcement $announcement, AnnouncementService $announcements): RedirectResponse
    {
        $user = $request->user();

        $fromStudent = str_starts_with($announcement->title, self::FROM_STUDENT);

        abort_unless(
            ($fromStudent || str_starts_with($announcement->title, self::FROM_GUARDIAN))
                && $announcement->school_id === $user->school_id
                && $announcement->recipients()->where('user_id', $user->id)->exists(),
            404,
        );

        // Người gửi phải vẫn là học sinh ghi trong tiêu đề, hoặc phụ huynh của em đó.
        preg_match('/\(([^()]+)\)$/u', $announcement->title, $match);
        $student = Student::query()
            ->where('school_id', $user->school_id)
            ->when(
                $announcement->student_id !== null,
                fn ($q) => $q->whereKey($announcement->student_id),
                fn ($q) => $q->where('student_code', $match[1] ?? ''),
            )
            ->where($fromStudent ? 'user_id' : 'parent_user_id', $announcement->created_by)
            ->firstOrFail();

        $body = $request->validate(['body' => ['required', 'string', 'min:2', 'max:500']])['body'];

        $announcements->createForUsers(
            $user->school_id,
            $user->id,
            AnnouncementType::General,
            self::FROM_TEACHER."{$student->full_name} ({$student->student_code})",
            trim($body)."\n— ".$user->full_name,
            null,
            [(int) $announcement->created_by],
            $student->id,
        );
        $announcements->markRead($user, $announcement);

        return redirect()->route('notifications.index')->with('status', $fromStudent ? 'Đã gửi trả lời cho học sinh.' : 'Đã gửi trả lời cho phụ huynh.');
    }
}
