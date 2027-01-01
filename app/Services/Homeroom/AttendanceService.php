<?php

namespace App\Services\Homeroom;

use App\Enums\AttendanceStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Attendance\AbsenceNotifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT ghi và đọc điểm danh theo ngày của lớp chủ nhiệm.
 * Mỗi ngày một lần cho cả lớp; chỉ lưu em vắng hoặc đi muộn (không có dòng = có mặt);
 * attendance_days cho biết ngày đó lớp đã điểm danh chưa.
 * Chỉ ghi được vào ngày lớp CÓ TIẾT trong thời khóa biểu (thứ Hai đến thứ Bảy, trong học kỳ),
 * từ hôm nay lùi tối đa config('attendance.edit_window_days') ngày. Ghi nhật ký trong cùng transaction.
 * Đọc (sheet, summary, absenceCounts) không kiểm quyền: quyền do route (SchoolClassPolicy::manageHomeroom).
 */
final class AttendanceService
{
    public const ACTION = 'attendance_saved';

    private const SUBJECT_TYPE = 'attendance';

    private const INSERT_CHUNK = 200;

    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /** Học kỳ của năm học lớp đang học mà chứa ngày này; null nếu ngoài mọi học kỳ. */
    public function semesterOn(SchoolClass $class, CarbonInterface $date): ?Semester
    {
        return Semester::query()
            ->where('school_id', $class->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();
    }

    /** Lớp có tiết trong thời khóa biểu vào ngày này không (thứ Hai đến thứ Bảy, trong học kỳ). */
    public function isLessonDay(SchoolClass $class, CarbonInterface $date): bool
    {
        if ($date->dayOfWeekIso > 6) {
            return false;
        }

        $semester = $this->semesterOn($class, $date);

        if ($semester === null) {
            return false;
        }

        return TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->where('class_id', $class->id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->exists();
    }

    /** Ngày này còn trong thời hạn được điểm danh hoặc sửa (không ở tương lai, không quá cũ). */
    public function isEditable(CarbonInterface $date): bool
    {
        $day = $date->toDateString();
        $today = today();

        return $day <= $today->toDateString()
            && $day >= $today->copy()->subDays($this->windowDays())->toDateString();
    }

    /** Ngày sớm nhất còn được điểm danh hoặc sửa. */
    public function earliestEditable(): CarbonInterface
    {
        return today()->subDays($this->windowDays());
    }

    public function isRecorded(SchoolClass $class, CarbonInterface $date): bool
    {
        return DB::table('attendance_days')
            ->where('class_id', $class->id)
            ->whereDate('attendance_date', $date->toDateString())
            ->exists();
    }

    /**
     * Bảng điểm danh của một ngày: mọi học sinh đang học lớp, kèm trạng thái đã lưu (null = có mặt).
     *
     * @return array{recorded: bool, rows: list<array{student: Student, status: ?AttendanceStatus, note: ?string}>}
     */
    public function sheet(SchoolClass $class, CarbonInterface $date): array
    {
        $marks = $this->marks($class, $date);
        $rows = [];

        foreach ($this->students($class) as $student) {
            $mark = $marks->get($student->id);

            $rows[] = [
                'student' => $student,
                'status' => $mark?->status,
                'note' => $mark?->note,
            ];
        }

        return ['recorded' => $this->isRecorded($class, $date), 'rows' => $rows];
    }

    /**
     * Thống kê chuyên cần một ngày (thẻ ở dashboard). Đi muộn vẫn tính là có đi học.
     *
     * @return array{lesson_day: bool, recorded: bool, total: int, absent: int, late: int, present: int, rate: ?int, list: list<array{student: Student, status: AttendanceStatus, note: ?string}>}
     *         rate (phần trăm đi học) và present là null khi lớp chưa điểm danh ngày đó
     */
    public function summary(SchoolClass $class, CarbonInterface $date): array
    {
        $students = $this->students($class);
        $recorded = $this->isRecorded($class, $date);
        $list = [];
        $absent = 0;
        $late = 0;

        if ($recorded) {
            foreach ($this->marks($class, $date) as $mark) {
                $student = $students->firstWhere('id', $mark->student_id);

                if ($student === null) {
                    continue; // em đã rời lớp
                }

                $list[] = ['student' => $student, 'status' => $mark->status, 'note' => $mark->note];
                $mark->status->isAbsence() ? $absent++ : $late++;
            }

            usort($list, fn (array $a, array $b): int => [$a['status']->isAbsence() ? 0 : 1, $a['student']->student_code]
                <=> [$b['status']->isAbsence() ? 0 : 1, $b['student']->student_code]);
        }

        $total = $students->count();
        $present = $recorded ? $total - $absent : null;

        return [
            'lesson_day' => $this->isLessonDay($class, $date),
            'recorded' => $recorded,
            'total' => $total,
            'absent' => $absent,
            'late' => $late,
            'present' => $present,
            'rate' => $recorded && $total > 0 ? (int) round($present / $total * 100) : null,
            'list' => $list,
        ];
    }

    /**
     * Số buổi vắng có phép, vắng không phép và đi muộn của từng học sinh trong học kỳ (em không có dòng nào thì toàn 0).
     *
     * @return array<int, array{excused: int, unexcused: int, late: int}> theo id học sinh
     */
    public function absenceCounts(SchoolClass $class, Semester $semester): array
    {
        $counts = [];

        foreach ($this->students($class) as $student) {
            $counts[$student->id] = ['excused' => 0, 'unexcused' => 0, 'late' => 0];
        }

        // Đếm theo học sinh: buổi vắng ở lớp cũ (trước khi chuyển lớp) vẫn được tính.
        $rows = Attendance::query()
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
     * Lưu điểm danh cả lớp cho một ngày, thay hoàn toàn kết quả lưu trước đó của ngày này.
     * $entries chỉ gồm em KHÔNG có mặt: [id học sinh => ['status' => 'excused|unexcused|late', 'note' => ?string]];
     * em không có trong mảng (hoặc status rỗng) là có mặt.
     *
     * Ném AuthorizationException nếu $actor không chủ nhiệm lớp; ValidationException nếu ngày không có tiết,
     * ngoài thời hạn, học sinh không thuộc lớp, trạng thái hoặc ghi chú sai.
     *
     * @param array<int|string, array{status?: mixed, note?: mixed}> $entries
     * @return int số học sinh vắng hoặc đi muộn đã lưu
     */
    public function save(User $actor, SchoolClass $class, CarbonInterface $date, array $entries): int
    {
        Gate::forUser($actor)->authorize('manageHomeroom', $class);

        $day = $date->toDateString();

        if (! $this->isLessonDay($class, $date)) {
            throw ValidationException::withMessages(['date' => 'Ngày này lớp không có tiết học.']);
        }

        if ($day > today()->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Không điểm danh trước cho ngày chưa tới.']);
        }

        if (! $this->isEditable($date)) {
            throw ValidationException::withMessages([
                'date' => 'Chỉ điểm danh hoặc sửa được trong '.$this->windowDays().' ngày gần nhất.',
            ]);
        }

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
                'student_id' => (int) $studentId,
                'attendance_date' => $day,
                'status' => $status->value,
                'note' => $note === '' ? null : $note,
                'recorded_by' => $actor->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $previous = Attendance::query()
            ->whereIn('student_id', $studentIds)
            ->whereDate('attendance_date', $day)
            ->where('status', AttendanceStatus::Unexcused->value)
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        DB::transaction(function () use ($actor, $class, $day, $rows, $now, $studentIds): void {
            // Chỉ thay dòng của học sinh đang học lớp: dòng của em đã chuyển đi được giữ nguyên.
            Attendance::query()
                ->whereIn('student_id', $studentIds)
                ->whereDate('attendance_date', $day)
                ->delete();

            foreach (array_chunk(array_values($rows), self::INSERT_CHUNK) as $chunk) {
                Attendance::query()->insert($chunk);
            }

            $dayRow = DB::table('attendance_days')
                ->where('class_id', $class->id)
                ->whereDate('attendance_date', $day);

            if ($dayRow->exists()) {
                $dayRow->update(['recorded_by' => $actor->id, 'updated_at' => $now]);
            } else {
                DB::table('attendance_days')->insert([
                    'school_id' => $class->school_id,
                    'class_id' => $class->id,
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
                'subject_id' => $class->id,
                'details' => [
                    'class' => $class->name,
                    'date' => $day,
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
        (new AbsenceNotifier())->retract(array_values(array_diff($previous, $nowUnexcused)), $date, 'cả ngày');
        (new AbsenceNotifier())->notify($class, $actor, $date, $newlyUnexcused, 'cả ngày');

        return count($rows);
    }

    private function windowDays(): int
    {
        return max(0, (int) config('attendance.edit_window_days', 7));
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Student> */
    private function students(SchoolClass $class)
    {
        return ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Attendance> theo id học sinh */
    private function marks(SchoolClass $class, CarbonInterface $date)
    {
        return Attendance::query()
            ->whereIn('student_id', $this->students($class)->modelKeys())
            ->whereDate('attendance_date', $date->toDateString())
            ->get()
            ->keyBy('student_id');
    }
}
