<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Services\Teaching\TeacherScheduleService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Lịch dạy tuần của chính giáo viên đang đăng nhập (không có id giáo viên trên URL nên không xem được lịch người khác).
 * Vai trò do route (EnsureRole::allow(Role::Teacher)).
 */
final class TeacherScheduleController extends Controller
{
    public function __construct(private readonly TeacherScheduleService $service) {}

    public function index(Request $request): View
    {
        $teacher = Teacher::query()->where('user_id', $request->user()->id)->first();

        abort_if($teacher === null, 403);

        $date = $this->parse($request->query('date')) ?? today();
        $week = $this->service->week($teacher, $date);
        $monday = $week['monday'];

        return view('teacher.schedule.index', [
            'teacher' => $teacher,
            'week' => $week,
            'monday' => $monday,
            'previous' => $monday->copy()->subWeek()->toDateString(),
            'next' => $monday->copy()->addWeek()->toDateString(),
            'isCurrentWeek' => $monday->toDateString() === today()->startOfWeek()->toDateString(),
            'picked' => $date->toDateString(),
            'today' => today(),
        ]);
    }

    /** Ngày YYYY-MM-DD hợp lệ thật (không nhận 2026-02-31); sai thì null (về tuần hiện tại). */
    private function parse(mixed $raw): ?CarbonInterface
    {
        if (! is_string($raw) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $raw);

        return $date !== false && $date->toDateString() === $raw ? $date : null;
    }
}
