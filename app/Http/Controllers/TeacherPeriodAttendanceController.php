<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\LeaveRequest;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Services\Attendance\PeriodAttendanceService;
use App\Services\Homeroom\AttendanceService;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Giáo viên bộ môn điểm danh theo tiết cho lớp và môn mình được phân công. Vai trò do route (EnsureRole),
 * quyền trên phân công do can:view,assignment; PeriodAttendanceService kiểm lại quyền, tiết trong lịch,
 * tiết nghỉ hoặc dạy thay và thời hạn khi lưu.
 */
final class TeacherPeriodAttendanceController extends Controller
{
    public function __construct(
        private readonly PeriodAttendanceService $service,
        private readonly AttendanceService $daily,
    ) {}

    public function show(Request $request, TeachingAssignment $assignment): View
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $class = $assignment->schoolClass;
        $date = $this->parse($request->query('date')) ?? today();
        $today = today();
        $future = $date->toDateString() > $today->toDateString();

        $lessons = $this->service->lessons($assignment, $date);
        $periodNumber = $this->pickPeriod($request->query('period'), $lessons);
        $lesson = null;

        foreach ($lessons as $item) {
            if ((int) $item['period']->number === $periodNumber) {
                $lesson = $item;
            }
        }

        $editable = ! $future && $this->daily->isEditable($date);
        $recorded = $lesson !== null && $lesson['recorded'];
        $canSheet = $lesson !== null
            && $lesson['status'] === PeriodAttendanceService::NORMAL
            && ! $future
            && ($editable || $recorded);

        $rows = $canSheet ? $this->service->sheet($assignment, $date, (int) $periodNumber)['rows'] : [];
        $semester = $this->daily->semesterOn($class, $date);

        if (! $recorded && $editable) {
            $rows = $this->withLeave($rows, $class->id, $date);
        }

        return view('teacher.subject.attendance', [
            'assignment' => $assignment,
            'class' => $class,
            'subject' => $assignment->subject,
            'date' => $date,
            'today' => $today,
            'future' => $future,
            'lessons' => $lessons,
            'periodNumber' => $periodNumber,
            'lesson' => $lesson,
            'editable' => $editable,
            'recorded' => $recorded,
            'rows' => $rows,
            'counts' => $rows !== [] && $semester !== null ? $this->service->absenceCounts($class, $semester) : [],
            'days' => $this->recentDays($assignment),
            'windowDays' => (int) config('attendance.edit_window_days', 7),
        ]);
    }

    public function store(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'period' => ['required', 'integer', 'min:1', 'max:30'],
            'entries' => ['nullable', 'array'],
            'entries.*.status' => ['nullable', 'string', 'max:20'],
            'entries.*.note' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'date' => 'Ngày điểm danh',
            'period' => 'Tiết',
            'entries' => 'Danh sách điểm danh',
        ]);

        $date = $this->parse($data['date']);

        if ($date === null) {
            return back()->withInput()->withErrors(['date' => 'Ngày điểm danh không hợp lệ.']);
        }

        $count = $this->service->save($request->user(), $assignment, $date, (int) $data['period'], $data['entries'] ?? []);

        return redirect()
            ->route('teacher.subject.attendance', [
                'assignment' => $assignment,
                'date' => $date->toDateString(),
                'period' => (int) $data['period'],
            ])
            ->with('status', 'Đã lưu điểm danh tiết '.(int) $data['period'].' ngày '.$date->format('d/m/Y').': '.$count.' em vắng hoặc đi muộn.');
    }

    /** Trang điểm danh của giáo viên dạy thay: chỉ đúng một tiết, một ngày. */
    public function showCover(Request $request, TimetableChange $change): View
    {
        $cover = $this->service->coverSheet($request->user(), $change);
        ['assignment' => $assignment, 'date' => $date, 'lesson' => $lesson, 'rows' => $rows] = $cover;

        $class = $assignment->schoolClass;
        $today = today();
        $future = $date->toDateString() > $today->toDateString();
        $editable = ! $future && $this->daily->isEditable($date);
        $recorded = $lesson['recorded'];

        if ($future || (! $editable && ! $recorded)) {
            $rows = [];
        } elseif (! $recorded) {
            $rows = $this->withLeave($rows, $class->id, $date);
        }

        $semester = $this->daily->semesterOn($class, $date);

        return view('teacher.subject.attendance', [
            'cover' => $change,
            'assignment' => $assignment,
            'class' => $class,
            'subject' => $assignment->subject,
            'date' => $date,
            'today' => $today,
            'future' => $future,
            'lessons' => [$lesson],
            'periodNumber' => (int) $lesson['period']->number,
            'lesson' => $lesson,
            'editable' => $editable,
            'recorded' => $recorded,
            'rows' => $rows,
            'counts' => $rows !== [] && $semester !== null ? $this->service->absenceCounts($class, $semester) : [],
            'days' => [],
            'windowDays' => (int) config('attendance.edit_window_days', 7),
        ]);
    }

    public function storeCover(Request $request, TimetableChange $change): RedirectResponse
    {
        $data = $request->validate([
            'entries' => ['nullable', 'array'],
            'entries.*.status' => ['nullable', 'string', 'max:20'],
            'entries.*.note' => ['nullable', 'string', 'max:1000'],
        ], [], ['entries' => 'Danh sách điểm danh']);

        $count = $this->service->saveCover($request->user(), $change, $data['entries'] ?? []);

        return redirect()
            ->route('teacher.cover.attendance', $change)
            ->with('status', 'Đã lưu điểm danh tiết dạy thay ngày '.$change->change_date->format('d/m/Y').': '.$count.' em vắng hoặc đi muộn.');
    }

    /** Đơn đã duyệt: chọn sẵn "Vắng có phép" khi CHƯA điểm danh; giáo viên vẫn phải bấm lưu. */
    private function withLeave(array $rows, int $classId, CarbonInterface $date): array
    {
        $onLeave = array_flip(LeaveRequest::approvedStudentIds($classId, $date));

        foreach ($rows as $i => $row) {
            if (isset($onLeave[$row['student']->id])) {
                $rows[$i]['status'] = AttendanceStatus::Excused;
                $rows[$i]['note'] = 'Có đơn xin nghỉ đã duyệt';
            }
        }

        return $rows;
    }

    /** Tiết được chọn: số tiết hợp lệ trong lịch của ngày, không thì tiết đầu tiên, không có tiết nào thì null. */
    private function pickPeriod(mixed $raw, array $lessons): ?int
    {
        $numbers = array_map(fn (array $l): int => (int) $l['period']->number, $lessons);

        if ($numbers === []) {
            return null;
        }

        if (is_string($raw) && ctype_digit($raw) && in_array((int) $raw, $numbers, true)) {
            return (int) $raw;
        }

        return $numbers[0];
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
     * Các ngày có tiết của phân công trong thời hạn được điểm danh (mới nhất trước).
     *
     * @return list<array{date: CarbonInterface, total: int, recorded: int}>
     */
    private function recentDays(TeachingAssignment $assignment): array
    {
        $days = [];
        $cursor = today();
        $earliest = $this->daily->earliestEditable();

        while ($cursor->toDateString() >= $earliest->toDateString()) {
            $lessons = $this->service->lessons($assignment, $cursor);

            if ($lessons !== []) {
                $days[] = [
                    'date' => $cursor->copy(),
                    'total' => count($lessons),
                    'recorded' => count(array_filter($lessons, fn (array $l): bool => $l['recorded'])),
                ];
            }

            $cursor = $cursor->copy()->subDay();
        }

        return $days;
    }
}
