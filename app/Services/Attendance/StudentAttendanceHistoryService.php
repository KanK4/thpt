<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\PeriodAttendance;
use App\Models\Semester;
use App\Models\Student;

/**
 * Trang Chuyên cần của học sinh / phụ huynh: toàn bộ lần vắng, muộn của một học kỳ và tổng theo tháng.
 * Chỉ đọc, KHÔNG kiểm quyền (quyền do route can:view,student).
 * Đơn vị: điểm danh ngày (GVCN) tính theo BUỔI, điểm danh bộ môn tính theo TIẾT; không cộng gộp hai loại.
 */
final class StudentAttendanceHistoryService
{
    /**
     * @param int|null $requestedSemesterId không thuộc năm học em có học thì bỏ qua
     * @param AttendanceStatus|null $type chỉ lọc danh sách; tổng theo tháng luôn tính cả học kỳ
     * @return array{
     *   semester: array{id: int, label: string}|null,
     *   years: list<array<string, mixed>>,
     *   terms: list<array<string, mixed>>,
     *   months: list<array<string, mixed>>,
     *   entries: list<array<string, mixed>>,
     *   total: int
     * }
     */
    public function build(Student $student, ?int $requestedSemesterId = null, ?AttendanceStatus $type = null): array
    {
        $semesters = Semester::query()
            ->whereIn('academic_year_id', ClassStudent::query()
                ->where('student_id', $student->id)
                ->select('academic_year_id'))
            ->with('academicYear')
            ->get()
            ->sortBy(fn (Semester $s): string => $s->academicYear->start_date->toDateString().'-'.$s->number)
            ->values();

        if ($semesters->isEmpty()) {
            return ['semester' => null, 'years' => [], 'terms' => [], 'months' => [], 'entries' => [], 'total' => 0];
        }

        // Mặc định: học kỳ đã bắt đầu gần nhất (kỳ đang học, hoặc kỳ vừa qua khi đang nghỉ).
        $today = today()->toDateString();
        $pick = fn ($list) => $list->last(fn (Semester $s): bool => $s->start_date->toDateString() <= $today) ?? $list->first();
        $current = $semesters->firstWhere('id', $requestedSemesterId) ?? $pick($semesters);
        $yearId = (int) $current->academic_year_id;

        $years = $semesters->groupBy('academic_year_id')
            ->map(function ($list) use ($pick, $yearId, $current): array {
                $active = (int) $list->first()->academic_year_id === $yearId;

                return [
                    'label' => $list->first()->academicYear->name,
                    'semester_id' => (int) ($active ? $current : $pick($list))->id,
                    'active' => $active,
                ];
            })
            ->values()->reverse()->values()->all();

        $terms = $semesters->where('academic_year_id', $yearId)
            ->map(fn (Semester $s): array => [
                'label' => "Học kỳ {$s->number}",
                'semester_id' => (int) $s->id,
                'active' => (int) $s->id === (int) $current->id,
            ])
            ->values()->all();

        $all = $this->entries($student, $current);

        $months = [];
        foreach ($all as $entry) {
            $key = substr($entry['sort'], 0, 7);
            $months[$key] ??= [
                'label' => 'Tháng '.substr($key, 5, 2).'/'.substr($key, 0, 4),
                'days' => ['excused' => 0, 'unexcused' => 0, 'late' => 0],
                'periods' => ['excused' => 0, 'unexcused' => 0, 'late' => 0],
            ];
            $months[$key][$entry['unit']][$entry['status']->value]++;
        }

        $shown = $type === null ? $all : array_values(array_filter($all, fn (array $e): bool => $e['status'] === $type));

        return [
            'semester' => ['id' => (int) $current->id, 'label' => "Học kỳ {$current->number} · {$current->academicYear->name}"],
            'years' => $years,
            'terms' => $terms,
            'months' => array_values($months),
            'entries' => $shown,
            'total' => count($all),
        ];
    }

    /** @return list<array<string, mixed>> mới nhất trước; cùng ngày thì cả ngày trước, rồi theo tiết */
    private function entries(Student $student, Semester $semester): array
    {
        $from = $semester->start_date->toDateString();
        $to = $semester->end_date->toDateString();
        $entries = [];

        $daily = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->get();

        foreach ($daily as $mark) {
            $entries[] = [
                'sort' => $mark->attendance_date->toDateString(),
                'order' => 0,
                'unit' => 'days',
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Cả ngày',
                'status' => $mark->status,
                'note' => $mark->note,
            ];
        }

        $periods = PeriodAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->with(['period:id,number', 'subject:id,name'])
            ->get();

        foreach ($periods as $mark) {
            $entries[] = [
                'sort' => $mark->attendance_date->toDateString(),
                'order' => (int) $mark->period->number,
                'unit' => 'periods',
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Tiết '.$mark->period->number.' · '.$mark->subject->name,
                'status' => $mark->status,
                'note' => $mark->note,
            ];
        }

        usort($entries, fn (array $a, array $b): int => [$b['sort'], $a['order']] <=> [$a['sort'], $b['order']]);

        return $entries;
    }
}
