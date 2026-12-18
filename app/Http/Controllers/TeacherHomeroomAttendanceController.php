<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Services\Homeroom\AttendanceService;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * GVCN điểm danh theo ngày cho lớp chủ nhiệm. Vai trò do route (EnsureRole), quyền trên từng lớp do
 * can:manageHomeroom,schoolClass; AttendanceService kiểm lại quyền, ngày có tiết và thời hạn khi lưu.
 */
final class TeacherHomeroomAttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $date = $this->parse($request->query('date')) ?? today();
        $today = today();

        $lessonDay = $this->service->isLessonDay($schoolClass, $date);
        $future = $date->toDateString() > $today->toDateString();
        $editable = $lessonDay && $this->service->isEditable($date);
        $recorded = $lessonDay && $this->service->isRecorded($schoolClass, $date);
        $semester = $this->service->semesterOn($schoolClass, $date);

        $sheet = $lessonDay && ! $future && ($editable || $recorded)
            ? $this->service->sheet($schoolClass, $date)
            : null;

        return view('teacher.homeroom.attendance', [
            'class' => $schoolClass,
            'date' => $date,
            'today' => $today,
            'lessonDay' => $lessonDay,
            'future' => $future,
            'editable' => $editable,
            'recorded' => $recorded,
            'rows' => $sheet['rows'] ?? [],
            'counts' => $sheet !== null && $semester !== null ? $this->service->absenceCounts($schoolClass, $semester) : [],
            'days' => $this->recentDays($schoolClass),
            'windowDays' => (int) config('attendance.edit_window_days', 7),
        ]);
    }

    public function store(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'entries' => ['nullable', 'array'],
            'entries.*.status' => ['nullable', 'string', 'max:20'],
            'entries.*.note' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'date' => 'Ngày điểm danh',
            'entries' => 'Danh sách điểm danh',
        ]);

        $date = $this->parse($data['date']);

        if ($date === null) {
            return back()->withInput()->withErrors(['date' => 'Ngày điểm danh không hợp lệ.']);
        }

        $count = $this->service->save($request->user(), $schoolClass, $date, $data['entries'] ?? []);

        return redirect()
            ->route('teacher.homeroom.attendance', ['schoolClass' => $schoolClass, 'date' => $date->toDateString()])
            ->with('status', 'Đã lưu điểm danh ngày '.$date->format('d/m/Y').': '.$count.' em vắng hoặc đi muộn.');
    }

    /** Ngày YYYY-MM-DD hợp lệ thật (không nhận 2026-02-31); sai thì null. */
    private function parse(mixed $raw): ?CarbonInterface
    {
        if (! is_string($raw) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $raw);

        return $date !== false && $date->toDateString() === $raw ? $date : null;
    }

    /**
     * Các ngày có tiết trong thời hạn được điểm danh (mới nhất trước), kèm đã điểm danh chưa.
     *
     * @return list<array{date: CarbonInterface, recorded: bool}>
     */
    private function recentDays(SchoolClass $class): array
    {
        $days = [];
        $cursor = today();
        $earliest = $this->service->earliestEditable();

        while ($cursor->toDateString() >= $earliest->toDateString()) {
            if ($this->service->isLessonDay($class, $cursor)) {
                $days[] = ['date' => $cursor->copy(), 'recorded' => $this->service->isRecorded($class, $cursor)];
            }

            $cursor = $cursor->copy()->subDay();
        }

        return $days;
    }
}
