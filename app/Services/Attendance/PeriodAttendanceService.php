<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\TimetableChangeType;
use App\Models\ActivityLog;
use App\Models\Period;
use App\Models\PeriodAttendance;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Homeroom\AttendanceService;
use App\Services\Homeroom\HomeroomClassService;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT ghi và đọc điểm danh THEO TIẾT của giáo viên bộ môn (bổ sung cho điểm danh theo ngày của GVCN).
 * Mỗi tiết của lớp trong một ngày một lần; chỉ lưu em vắng hoặc đi muộn (không có dòng = có mặt);
 * period_attendance_sessions cho biết tiết đó đã điểm danh chưa.
 * Chỉ điểm danh được tiết nằm trong thời khóa biểu CỦA CHÍNH giáo viên (đúng lớp, môn, thứ), chưa bị hủy
 * và chưa giao người khác dạy thay, từ hôm nay lùi tối đa config('attendance.edit_window_days') ngày (dùng chung với GVCN).
 * Quyền theo phân công do TeachingAssignmentPolicy::view; save() kiểm lại. Đọc không kiểm quyền (quyền do route).
 * Giáo viên DẠY THAY không có phân công của lớp nên đi đường riêng: cover(), coverSheet(), saveCover(),
 * quyền suy ra từ thay đổi lịch (timetable_changes) và chỉ đúng tiết, đúng ngày đó.
 * Ghi nhật ký trong cùng transaction. Lỗi nghiệp vụ là ValidationException (khóa date, period, attendance).
 */
final class PeriodAttendanceService
{
    public const ACTION = 'period_attendance_saved';

    public const NORMAL = 'normal';

    public const CANCELLED = 'cancelled';

    public const SUBSTITUTED = 'substituted';

    private const SUBJECT_TYPE = 'period_attendance';

    private const INSERT_CHUNK = 200;

    public function __construct(
        private readonly ?AttendanceService $daily = null,
        private readonly ?HomeroomClassService $homeroom = null,
    ) {}

    /**
     * Các tiết của phân công trong ngày này (theo số tiết), kèm trạng thái và đã điểm danh chưa.
     * status: normal (điểm danh được), cancelled (tiết nghỉ), substituted (giáo viên khác dạy thay).
     *
     * @return list<array{period: Period, status: string, recorded: bool}>
     */
    public function lessons(TeachingAssignment $assignment, CarbonInterface $date): array
    {
        if ($date->dayOfWeekIso > 6) {
            return [];
        }

        $class = $this->classOf($assignment);
        $semester = $this->daily()->semesterOn($class, $date);

        if ($semester === null) {
            return [];
        }

        $day = $date->toDateString();

        $entries = TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->where('class_id', $assignment->class_id)
            ->where('subject_id', $assignment->subject_id)
            ->where('teacher_id', $assignment->teacher_id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->with([
                'period:id,number,start_time,end_time',
                'changes' => fn ($query) => $query->whereDate('change_date', $day),
            ])
            ->get()
            ->sortBy(fn (TimetableEntry $entry): int => (int) $entry->period->number)
            ->values();

        if ($entries->isEmpty()) {
            return [];
        }

        $recorded = DB::table('period_attendance_sessions')
            ->where('class_id', $assignment->class_id)
            ->whereDate('attendance_date', $day)
            ->pluck('period_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $lessons = [];

        foreach ($entries as $entry) {
            $lessons[] = [
                'period' => $entry->period,
                'status' => $this->statusOf($entry, $assignment),
                'recorded' => in_array((int) $entry->period_id, $recorded, true),
            ];
        }

        return $lessons;
    }

    /**
     * Bảng điểm danh một tiết: mọi học sinh đang học lớp, kèm trạng thái đã lưu (null = có mặt).
     * Tiết không có trong lịch của giáo viên thì rows rỗng.
     *
     * @return array{recorded: bool, rows: list<array{student: Student, status: ?AttendanceStatus, note: ?string}>}
     */
    public function sheet(TeachingAssignment $assignment, CarbonInterface $date, int $periodNumber): array
    {
        $lesson = $this->lesson($assignment, $date, $periodNumber);

        if ($lesson === null) {
            return ['recorded' => false, 'rows' => []];
        }

        return ['recorded' => $lesson['recorded'], 'rows' => $this->rows($assignment, $date, (int) $lesson['period']->id)];
    }

    /**
     * Tiết dạy thay của $actor theo một thay đổi lịch. Ném AuthorizationException nếu thay đổi đó không giao tiết cho họ.
     *
     * @return array{assignment: TeachingAssignment, date: CarbonInterface, lesson: array{period: Period, status: string, recorded: bool}}
     */
    public function cover(User $actor, TimetableChange $change): array
    {
        $teacherId = Teacher::query()->where('user_id', $actor->id)->value('id');

        if ($teacherId === null
            || (int) $change->school_id !== (int) $actor->school_id
            || $change->type !== TimetableChangeType::Substitute
            || (int) $change->new_teacher_id !== (int) $teacherId) {
            throw new AuthorizationException('Bạn không được phân công dạy thay tiết này.');
        }

        $entry = $change->entry()->with('period:id,number,start_time,end_time')->first();
        $assignment = $entry === null ? null : TeachingAssignment::query()
            ->where('class_id', $entry->class_id)
            ->where('subject_id', $entry->subject_id)
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject'])
            ->first();

        $date = $change->change_date->copy()->startOfDay();
        $semester = $assignment === null ? null : $this->daily()->semesterOn($assignment->schoolClass, $date);

        if ($semester === null || (int) $semester->id !== (int) $entry->semester_id || (int) $entry->teacher_id === (int) $teacherId) {
            throw new AuthorizationException('Tiết dạy thay này không còn trong thời khóa biểu.');
        }

        $recorded = DB::table('period_attendance_sessions')
            ->where('class_id', $entry->class_id)
            ->where('period_id', $entry->period_id)
            ->whereDate('attendance_date', $date->toDateString())
            ->exists();

        return [
            'assignment' => $assignment,
            'date' => $date,
            'lesson' => ['period' => $entry->period, 'status' => self::NORMAL, 'recorded' => $recorded],
        ];
    }

    /** Bảng điểm danh của tiết dạy thay. */
    public function coverSheet(User $actor, TimetableChange $change): array
    {
        $cover = $this->cover($actor, $change);

        return $cover + ['rows' => $this->rows($cover['assignment'], $cover['date'], (int) $cover['lesson']['period']->id)];
    }

    /** @return list<array{student: Student, status: ?AttendanceStatus, note: ?string}> */
    private function rows(TeachingAssignment $assignment, CarbonInterface $date, int $periodId): array
    {
        $students = $this->students($this->classOf($assignment));
        $marks = PeriodAttendance::query()
            ->whereIn('student_id', $students->modelKeys())
            ->where('period_id', $periodId)
            ->whereDate('attendance_date', $date->toDateString())
            ->get()
            ->keyBy('student_id');

        $rows = [];

        foreach ($students as $student) {
            $mark = $marks->get($student->id);

            $rows[] = ['student' => $student, 'status' => $mark?->status, 'note' => $mark?->note];
        }

        return $rows;
    }

    /**
     * Số TIẾT vắng có phép, vắng không phép và đi muộn của từng học sinh trong học kỳ, mọi môn
     * (em không có dòng nào thì toàn 0). Dùng cho thẻ chuyên cần và cảnh báo "nghỉ nhiều" của GVCN.
     *
     * @return array<int, array{excused: int, unexcused: int, late: int}> theo id học sinh
     */
    public function absenceCounts(SchoolClass $class, Semester $semester): array
    {
        $counts = [];

        foreach ($this->students($class) as $student) {
            $counts[$student->id] = ['excused' => 0, 'unexcused' => 0, 'late' => 0];
        }

        $rows = PeriodAttendance::query()
            ->whereIn('student_id', array_keys($counts))
            ->whereDate('attendance_date', '>=', $semester->start_date->toDateString())
            ->whereDate('attendance_date', '<=', $semester->end_date->toDateString())
            ->selectRaw('student_id, status, count(*) as total')
            ->groupBy('student_id', 'status')
            ->get();

        foreach ($rows as $row) {
            $studentId = (int) $row->student_id;

            if (isset($counts[$studentId])) {
                $counts[$studentId][$row->status->value] = (int) $row->total;
            }
        }

        return $counts;
    }

    /**
     * Lưu điểm danh một tiết, thay hoàn toàn kết quả lưu trước đó của tiết này.
     * $entries chỉ gồm em KHÔNG có mặt: [id học sinh => ['status' => 'excused|unexcused|late', 'note' => ?string]];
     * em không có trong mảng (hoặc status rỗng) là có mặt.
     *
     * Ném AuthorizationException nếu $actor không được phân công; ValidationException nếu ngày chưa tới hoặc quá hạn,
     * không có tiết đó trong lịch của giáo viên, tiết nghỉ hoặc có người dạy thay, học sinh không thuộc lớp, trạng thái hoặc ghi chú sai.
     *
     * @param array<int|string, array{status?: mixed, note?: mixed}> $entries
     * @return int số học sinh vắng hoặc đi muộn đã lưu
     */
    public function save(User $actor, TeachingAssignment $assignment, CarbonInterface $date, int $periodNumber, array $entries): int
    {
        Gate::forUser($actor)->authorize('view', $assignment);

        $this->assertDateOpen($date);

        $lesson = $this->lesson($assignment, $date, $periodNumber);

        if ($lesson === null) {
            throw ValidationException::withMessages(['period' => 'Ngày này bạn không có tiết đó của lớp trong thời khóa biểu.']);
        }

        if ($lesson['status'] === self::CANCELLED) {
            throw ValidationException::withMessages(['period' => 'Tiết này đã nghỉ nên không điểm danh.']);
        }

        if ($lesson['status'] === self::SUBSTITUTED) {
            throw ValidationException::withMessages(['period' => 'Tiết này có giáo viên khác dạy thay nên bạn không điểm danh.']);
        }

        return $this->write($actor, $assignment, $lesson['period'], $date, $entries);
    }

    /**
     * Giáo viên dạy thay lưu điểm danh đúng tiết được giao. Cùng quy tắc ngày và dữ liệu như save().
     *
     * @param array<int|string, array{status?: mixed, note?: mixed}> $entries
     */
    public function saveCover(User $actor, TimetableChange $change, array $entries): int
    {
        $cover = $this->cover($actor, $change);
        $this->assertDateOpen($cover['date']);

        return $this->write($actor, $cover['assignment'], $cover['lesson']['period'], $cover['date'], $entries);
    }

    private function assertDateOpen(CarbonInterface $date): void
    {
        if ($date->toDateString() > today()->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Không điểm danh trước cho ngày chưa tới.']);
        }

        if (! $this->daily()->isEditable($date)) {
            throw ValidationException::withMessages([
                'date' => 'Chỉ điểm danh hoặc sửa được trong '.max(0, (int) config('attendance.edit_window_days', 7)).' ngày gần nhất.',
            ]);
        }
    }

    /** @param array<int|string, array{status?: mixed, note?: mixed}> $entries */
    private function write(User $actor, TeachingAssignment $assignment, Period $period, CarbonInterface $date, array $entries): int
    {
        $class = $this->classOf($assignment);
        $day = $date->toDateString();
        $studentIds = array_map('intval', $this->students($class)->modelKeys());
        $maxNote = (int) config('attendance.note_max_length', 255);
        $now = now();
        $rows = [];

        foreach ($entries as $studentId => $entry) {
            $rawStatus = (string) ($entry['status'] ?? '');

            if ($rawStatus === '') {
                continue; // có mặt
            }

            if (! in_array((int) $studentId, $studentIds, true)) {
                throw ValidationException::withMessages(['attendance' => 'Có học sinh không thuộc lớp này.']);
            }

            $status = AttendanceStatus::tryFrom($rawStatus);

            if ($status === null) {
                throw ValidationException::withMessages(['attendance' => 'Trạng thái điểm danh không hợp lệ.']);
            }

            $note = trim((string) ($entry['note'] ?? ''));

            if (mb_strlen($note) > $maxNote) {
                throw ValidationException::withMessages(['attendance' => "Ghi chú tối đa {$maxNote} ký tự."]);
            }

            $rows[(int) $studentId] = [
                'school_id' => $class->school_id,
                'class_id' => $class->id,
                'subject_id' => $assignment->subject_id,
                'period_id' => $period->id,
                'student_id' => (int) $studentId,
                'attendance_date' => $day,
                'status' => $status->value,
                'note' => $note === '' ? null : $note,
                'recorded_by' => $actor->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $subjectName = $assignment->loadMissing('subject')->subject->name;

        $studentIds = array_map('intval', $this->students($class)->modelKeys());
        $previous = PeriodAttendance::query()
            ->whereIn('student_id', $studentIds)
            ->where('period_id', $period->id)
            ->whereDate('attendance_date', $day)
            ->where('status', AttendanceStatus::Unexcused->value)
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        DB::transaction(function () use ($actor, $assignment, $class, $period, $day, $rows, $now, $subjectName, $studentIds): void {
            PeriodAttendance::query()
                ->whereIn('student_id', $studentIds)
                ->where('period_id', $period->id)
                ->whereDate('attendance_date', $day)
                ->delete();

            foreach (array_chunk(array_values($rows), self::INSERT_CHUNK) as $chunk) {
                PeriodAttendance::query()->insert($chunk);
            }

            $session = DB::table('period_attendance_sessions')
                ->where('class_id', $class->id)
                ->where('period_id', $period->id)
                ->whereDate('attendance_date', $day);

            if ($session->exists()) {
                $session->update(['subject_id' => $assignment->subject_id, 'recorded_by' => $actor->id, 'updated_at' => $now]);
            } else {
                DB::table('period_attendance_sessions')->insert([
                    'school_id' => $class->school_id,
                    'class_id' => $class->id,
                    'subject_id' => $assignment->subject_id,
                    'period_id' => $period->id,
                    'attendance_date' => $day,
                    'recorded_by' => $actor->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $byStatus = array_count_values(array_column($rows, 'status'));

            ActivityLog::query()->create([
                'school_id' => $class->school_id,
                'user_id' => $actor->id,
                'action' => self::ACTION,
                'subject_type' => self::SUBJECT_TYPE,
                'subject_id' => $assignment->id,
                'details' => [
                    'class' => $class->name,
                    'subject' => $subjectName,
                    'date' => $day,
                    'period' => (int) $period->number,
                    'excused' => $byStatus[AttendanceStatus::Excused->value] ?? 0,
                    'unexcused' => $byStatus[AttendanceStatus::Unexcused->value] ?? 0,
                    'late' => $byStatus[AttendanceStatus::Late->value] ?? 0,
                ],
            ]);
        });

        $newlyUnexcused = array_values(array_diff(
            array_keys(array_filter($rows, fn (array $r): bool => $r['status'] === AttendanceStatus::Unexcused->value)),
            $previous,
        ));
        $nowUnexcused = array_keys(array_filter($rows, fn (array $r): bool => $r['status'] === AttendanceStatus::Unexcused->value));
        (new AbsenceNotifier())->retract(array_values(array_diff($previous, $nowUnexcused)), $date, "tiết {$period->number} môn ");
        (new AbsenceNotifier())->notify($class, $actor, $date, $newlyUnexcused, "tiết {$period->number} môn {$subjectName}");

        return count($rows);
    }

    /** @return array{period: Period, status: string, recorded: bool}|null */
    private function lesson(TeachingAssignment $assignment, CarbonInterface $date, int $periodNumber): ?array
    {
        foreach ($this->lessons($assignment, $date) as $lesson) {
            if ((int) $lesson['period']->number === $periodNumber) {
                return $lesson;
            }
        }

        return null;
    }

    private function statusOf(TimetableEntry $entry, TeachingAssignment $assignment): string
    {
            $change = $entry->getRelation('changes')->first();

        if ($change === null) {
            return self::NORMAL;
        }

        if ($change->type === TimetableChangeType::Cancelled) {
            return self::CANCELLED;
        }

        if ($change->type === TimetableChangeType::Substitute
            && $change->new_teacher_id !== null
            && (int) $change->new_teacher_id !== (int) $assignment->teacher_id) {
            return self::SUBSTITUTED;
        }

        return self::NORMAL;
    }

    private function classOf(TeachingAssignment $assignment): SchoolClass
    {
        return $assignment->loadMissing('schoolClass')->schoolClass;
    }

    private function daily(): AttendanceService
    {
        return $this->daily ?? new AttendanceService();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Student> */
    private function students(SchoolClass $class)
    {
        return ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
    }
}
