<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\PeriodAttendance;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * Chuyên cần mà HỌC SINH / PHỤ HUYNH được xem (chỉ đọc, KHÔNG kiểm quyền: quyền do route can:view,student).
 * Số buổi (điểm danh ngày của GVCN) và số tiết (điểm danh của giáo viên bộ môn) trong một học kỳ,
 * kèm vài lần gần nhất. Kỳ xem: $semesterId nếu thuộc trường của học sinh, không thì kỳ chứa ngày hôm nay.
 */
final class StudentAttendanceService
{
    private const RECENT = 6;

    /**
     * @return array{
     *     semester_label: string|null,
     *     has_any: bool,
     *     days: array{absent: int, excused: int, unexcused: int, late: int},
     *     periods: array{absent: int, excused: int, unexcused: int, late: int},
     *     recent: list<array{date: string, where: string, label: string, note: string|null}>
     * }
     */
    public function forStudent(Student $student, ?int $semesterId = null): array
    {
        $semester = null;

        if ($semesterId !== null) {
            $semester = Semester::query()->with('academicYear')
                ->where('school_id', $student->school_id)
                ->find($semesterId);
        }

        if ($semester === null) {
            $today = today()->toDateString();
            $semester = Semester::query()->with('academicYear')
                ->where('school_id', $student->school_id)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->first();
        }

        if ($semester === null) {
            return ['semester_label' => null, 'has_any' => false, 'days' => $this->zero(), 'periods' => $this->zero(), 'recent' => []];
        }

        $from = $semester->start_date->toDateString();
        $to = $semester->end_date->toDateString();

        $daily = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->get();

        $periods = PeriodAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->with(['period:id,number', 'subject:id,name'])
            ->get();

        $recent = [];

        foreach ($daily as $mark) {
            $recent[] = [
                'sort' => $mark->attendance_date->toDateString().'-0',
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Cả ngày',
                'label' => $mark->status->label(),
                'note' => $mark->note,
            ];
        }

        foreach ($periods as $mark) {
            $recent[] = [
                'sort' => $mark->attendance_date->toDateString().'-1',
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Tiết '.$mark->period->number.' · '.$mark->subject->name,
                'label' => $mark->status->label(),
                'note' => $mark->note,
            ];
        }

        usort($recent, fn (array $a, array $b): int => strcmp($b['sort'], $a['sort']));

        $recent = array_map(
            fn (array $row): array => ['date' => $row['date'], 'where' => $row['where'], 'label' => $row['label'], 'note' => $row['note']],
            array_slice($recent, 0, self::RECENT),
        );

        return [
            'semester_label' => "Học kỳ {$semester->number} · {$semester->academicYear->name}",
            'has_any' => $daily->isNotEmpty() || $periods->isNotEmpty(),
            'days' => $this->counts($daily),
            'periods' => $this->counts($periods),
            'recent' => $recent,
        ];
    }

    /** @return array{absent: int, excused: int, unexcused: int, late: int} */
    private function zero(): array
    {
        return ['absent' => 0, 'excused' => 0, 'unexcused' => 0, 'late' => 0];
    }

    /**
     * @param Collection<int, Attendance|PeriodAttendance> $marks
     * @return array{absent: int, excused: int, unexcused: int, late: int}
     */
    private function counts(Collection $marks): array
    {
        $excused = $marks->filter(fn ($m): bool => $m->status === AttendanceStatus::Excused)->count();
        $unexcused = $marks->filter(fn ($m): bool => $m->status === AttendanceStatus::Unexcused)->count();
        $late = $marks->filter(fn ($m): bool => $m->status === AttendanceStatus::Late)->count();

        return ['absent' => $excused + $unexcused, 'excused' => $excused, 'unexcused' => $unexcused, 'late' => $late];
    }
}
