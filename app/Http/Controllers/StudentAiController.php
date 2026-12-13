<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ai\SendAiMessageRequest;
use App\Models\AiConversation;
use App\Models\Student;
use App\Services\Ai\AiChatService;
use App\Services\Ai\AiSettings;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang chat với Trợ lý AI. Controller mỏng: quyền do route (EnsureRole + can:chat,student),
 * nghiệp vụ (công tắc, giới hạn, gọi mô hình, lưu tin) do AiChatService.
 */
final class StudentAiController extends Controller
{
    public function index(Request $request, Student $student, DashboardService $dashboard, AiSettings $settings): View
    {
        $conversation = null;
        $requestedId = $request->integer('conversation');

        if ($requestedId > 0) {
            $conversation = AiConversation::query()
                ->where('student_id', $student->id)
                ->whereKey($requestedId)
                ->first();

            abort_if($conversation === null, 404);
        }

        return view('student.ai', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'enabled' => $settings->isEnabled($student->school_id),
            'conversation' => $conversation,
            'messages' => $conversation === null ? collect() : $conversation->messages()->orderBy('id')->get(),
            'conversations' => AiConversation::query()
                ->where('student_id', $student->id)
                ->orderByDesc('id')
                ->limit(20)
                ->get(['id', 'title', 'created_at']),
        ]);
    }

    public function send(SendAiMessageRequest $request, Student $student, AiChatService $chat): RedirectResponse
    {
        $data = $request->validated();

        $reply = $chat->send(
            $request->user(),
            $student,
            (string) $data['message'],
            isset($data['conversation_id']) ? (int) $data['conversation_id'] : null,
        );

        return redirect()->route('student.ai', [
            'student' => $student,
            'conversation' => $reply->ai_conversation_id,
        ]);
    }
        /** Xóa mềm một cuộc trò chuyện của chính học sinh; cuộc của người khác hoặc đã xóa thì 404. */
    public function destroy(Request $request, Student $student, int $conversation): RedirectResponse
    {
        $target = AiConversation::query()
            ->where('student_id', $student->id)
            ->whereKey($conversation)
            ->firstOrFail();

        $target->delete();

        $current = $request->integer('current');

        if ($current > 0 && $current !== $target->id) {
            $stillThere = AiConversation::query()
                ->where('student_id', $student->id)
                ->whereKey($current)
                ->exists();

            if ($stillThere) {
                return redirect()->route('student.ai', ['student' => $student, 'conversation' => $current]);
            }
        }

        return redirect()->route('student.ai', ['student' => $student]);
    }

    /** Xóa mềm mọi cuộc trò chuyện của chính học sinh (tin nhắn giữ lại để vẫn tính giới hạn ngày). */
    public function destroyAll(Student $student): RedirectResponse
    {
        AiConversation::query()->where('student_id', $student->id)->delete();

        return redirect()->route('student.ai', ['student' => $student]);
    }
}