<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Student;
use App\Services\Analysis\StudentPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Nút "AI gợi ý" trên trang Phân tích. Quyền do route (EnsureRole + can:view,student). */
final class StudentPlanController extends Controller
{
    public function __invoke(Request $request, Student $student, StudentPlanService $plans): RedirectResponse
    {
        $semesterId = $request->integer('semester') ?: null;
        $back = redirect()->to(route('student.analysis', array_filter(['student' => $student, 'semester' => $semesterId])).'#ai-summary');

        // Giới hạn mỗi người mỗi ngày để giữ hạn mức gọi AI.
        $limit = (int) config('ai.limits.daily_plans');
        $key = 'ai-plan:'.$request->user()->id.':'.today()->toDateString();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $back->withErrors(['ai' => "Hôm nay đã tạo tối đa {$limit} lần, mai thử lại nhé."]);
        }

        $text = $plans->generate($student, $semesterId, $request->user()->hasRole(Role::Guardian));

        if ($text === null) {
            return $back->withErrors(['ai' => 'Chưa có điểm đã công bố để gợi ý.']);
        }

        RateLimiter::hit($key, 86400);

        return $back->with('ai_summary', $text);
    }
}
