<?php

namespace App\Services\Teaching;

use App\Enums\TimetableChangeType;
use App\Models\Period;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\RoomName;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Lịch dạy tuần của một giáo viên (thứ Hai đến thứ Bảy): tiết mình dạy theo thời khóa biểu, trừ tiết đã giao người khác dạy thay,
 * kèm tiết mình dạy thay người khác (cover_id để điểm danh). Mỗi tiết có trạng thái, và nếu điểm danh được (tiết của chính mình, không nghỉ, không giao người khác)
 * thì kèm id phân công để dẫn tới trang điểm danh tiết. Chỉ đọc, không kiểm quyền (quyền do route: chỉ xem lịch của chính mình).
 */
final class TeacherScheduleService
{
    public const NORMAL = 'normal';

    public const CANCELLED = 'cancelled';

    public const SUBSTITUTED_OUT = 'substituted_out';

    public const SUBSTITUTED_IN = 'substituted_in';

    /**
     * @return array{
     *     monday: CarbonInterface,
     *     semester: ?Semester,
     *     days: list<array{date: CarbonInterface, is_today: bool}>,
     *     periods: \Illuminate\Database\Eloquent\Collection<int, Period>,
     *     cells: array<int, array<int, list<array{class_id: int, class: string, subject: string, status: string, assignment_id: ?int, cover_id: ?int, recorded: bool, room: ?string, room_changed: bool, date: CarbonInterface}>>>
     * } cells[chỉ số ngày 0..5][số tiết] = danh sách tiết
     */
    public function week(Teacher $teacher, CarbonInterface $anyDate): array
    {
        $monday = $anyDate->copy()->startOfWeek();
        $saturday = $monday->copy()->addDays(5);
        $today = today()->toDateString();

        $days = [];
        for ($i = 0; $i < 6; $i++) {
            $date = $monday->copy()->addDays($i);
            $days[] = ['date' => $date, 'is_today' => $date->toDateString() === $today];
        }

        $periods = Period::query()->where('school_id', $teacher->school_id)->orderBy('number')->get();

        $semester = Semester::query()
            ->where('school_id', $teacher->school_id)
            ->whereDate('start_date', '<=', $saturday->toDateString())
            ->whereDate('end_date', '>=', $monday->toDateString())
            ->orderBy('start_date')
            ->first();

        $result = ['monday' => $monday, 'semester' => $semester, 'days' => $days, 'periods' => $periods, 'cells' => []];

        if ($semester === null) {
            return $result;
        }

        $from = $monday->toDateString();
        $to = $saturday->toDateString();
        $weekChanges = fn ($query) => $query->whereDate('change_date', '>=', $from)->whereDate('change_date', '<=', $to);

        $own = TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->where('teacher_id', $teacher->id)
            ->with(['period:id,number,start_time,end_time', 'changes' => $weekChanges])
            ->get();

        $incoming = TimetableChange::query()
            ->where('new_teacher_id', $teacher->id)
            ->where('type', TimetableChangeType::Substitute->value)
            ->whereDate('change_date', '>=', $from)
            ->whereDate('change_date', '<=', $to)
            ->get();

        $incomingEntries = $incoming->isEmpty()
            ? collect()
            : TimetableEntry::query()
                ->where('semester_id', $semester->id)
                ->whereIn('id', $incoming->pluck('timetable_entry_id')->unique()->all())
                ->where('teacher_id', '!=', $teacher->id)
                ->with('period:id,number,start_time,end_time')
                ->get()
                ->keyBy('id');

        $classNames = SchoolClass::query()
            ->whereIn('id', $own->pluck('class_id')->merge($incomingEntries->pluck('class_id'))->unique()->all())
            ->pluck('name', 'id');
        $subjectNames = Subject::query()
            ->whereIn('id', $own->pluck('subject_id')->merge($incomingEntries->pluck('subject_id'))->unique()->all())
            ->pluck('name', 'id');

        $roomNames = Room::query()->where('school_id', $teacher->school_id)->pluck('name', 'id')
            ->map(fn (string $name): string => RoomName::label($name));

        $assignments = TeachingAssignment::query()->where('teacher_id', $teacher->id)->get()
            ->mapWithKeys(fn (TeachingAssignment $a): array => [$a->class_id.'|'.$a->subject_id => (int) $a->id]);

        $recorded = DB::table('period_attendance_sessions')
            ->whereIn('class_id', $own->pluck('class_id')->merge($incomingEntries->pluck('class_id'))->unique()->all())
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->get(['class_id', 'period_id', 'attendance_date'])
            ->mapWithKeys(fn ($row): array => [$row->class_id.'|'.$row->period_id.'|'.substr((string) $row->attendance_date, 0, 10) => true]);

        $inRange = fn (string $day): bool => $day >= $semester->start_date->toDateString() && $day <= $semester->end_date->toDateString();
        $cells = [];

        foreach ($own as $entry) {
            $index = (int) $entry->day_of_week - 1;

            if ($index < 0 || $index > 5) {
                continue;
            }

            $date = $monday->copy()->addDays($index);
            $day = $date->toDateString();

            if (! $inRange($day)) {
                continue;
            }

            $change = $entry->changes->first(fn ($c): bool => substr((string) $c->change_date, 0, 10) === $day);
            $status = self::NORMAL;

            if ($change !== null && $change->type === TimetableChangeType::Cancelled) {
                $status = self::CANCELLED;
            } elseif ($change !== null && $change->type === TimetableChangeType::Substitute
                && $change->new_teacher_id !== null && (int) $change->new_teacher_id !== (int) $teacher->id) {
                $status = self::SUBSTITUTED_OUT;
            }

            $moved = $status === self::NORMAL && $change?->type === TimetableChangeType::RoomChanged && $change->new_room_id !== null;

            $cells[$index][(int) $entry->period->number][] = [
                'class_id' => (int) $entry->class_id,
                'class' => (string) ($classNames[$entry->class_id] ?? ''),
                'subject' => (string) ($subjectNames[$entry->subject_id] ?? ''),
                'room' => $roomNames[$moved ? $change->new_room_id : $entry->room_id] ?? null,
                'room_changed' => $moved,
                'status' => $status,
                'assignment_id' => $status === self::NORMAL ? ($assignments[$entry->class_id.'|'.$entry->subject_id] ?? null) : null,
                'cover_id' => null,
                'recorded' => isset($recorded[$entry->class_id.'|'.$entry->period_id.'|'.$day]),
                'date' => $date,
            ];
        }

        foreach ($incoming as $change) {
            $entry = $incomingEntries->get($change->timetable_entry_id);

            if ($entry === null) {
                continue;
            }

            $day = substr((string) $change->change_date, 0, 10);
            $date = \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $day);
            $index = $date->dayOfWeekIso - 1;

            if ($index < 0 || $index > 5 || ! $inRange($day)) {
                continue;
            }

            $cells[$index][(int) $entry->period->number][] = [
                'class_id' => (int) $entry->class_id,
                'class' => (string) ($classNames[$entry->class_id] ?? ''),
                'subject' => (string) ($subjectNames[$entry->subject_id] ?? ''),
                'room' => $roomNames[$entry->room_id] ?? null,
                'room_changed' => false,
                'status' => self::SUBSTITUTED_IN,
                'assignment_id' => null,
                'cover_id' => (int) $change->id,
                'recorded' => isset($recorded[$entry->class_id.'|'.$entry->period_id.'|'.$day]),
                'date' => $date,
            ];
        }

        $result['cells'] = $cells;

        return $result;
    }
}
