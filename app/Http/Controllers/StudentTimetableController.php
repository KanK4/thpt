<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use App\Services\Timetable\TimetableService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Trang Thời khóa biểu theo tuần của học sinh (thứ Hai đến thứ Bảy).
 * Quyền xem do route (EnsureRole + can:view,student). Không tính gì ở đây: mỗi ngày gọi TimetableService::forDay.
 * Tuần chọn bằng ?date=YYYY-MM-DD (ngày bất kỳ trong tuần); thiếu hoặc sai thì lấy hôm nay.
 */
final class StudentTimetableController extends Controller
{
    private const WEEKDAYS = ['Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

    public function __invoke(
        Request $request,
        Student $student,
        DashboardService $dashboard,
        TimetableService $timetable,
    ): View {
        $today = CarbonImmutable::today();
        $monday = $this->requestedDate($request->query('date'), $today)->startOfWeek();

        $days = [];

        foreach (self::WEEKDAYS as $index => $label) {
            $date = $monday->addDays($index);

            $days[] = [
                'label' => $label,
                'date' => $date,
                'is_today' => $date->isSameDay($today),
                'lessons' => $timetable->forDay($student, $date),
            ];
        }

        return view('student.timetable', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'days' => $days,
            'monday' => $monday,
            'previous' => $monday->subWeek()->toDateString(),
            'next' => $monday->addWeek()->toDateString(),
            'isCurrentWeek' => $monday->isSameDay($today->startOfWeek()),
        ]);
    }

    private function requestedDate(mixed $raw, CarbonImmutable $fallback): CarbonImmutable
    {
        if (! is_string($raw) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $fallback;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $raw);
        } catch (Throwable) {
            return $fallback;
        }

        return ($date !== false && $date->format('Y-m-d') === $raw) ? $date : $fallback;
    }
}