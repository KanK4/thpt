<?php

namespace App\Services\Homework;

use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\Student;
use Carbon\CarbonInterface;

/**
 * Lịch bài tập và kiểm tra của lớp học sinh (năm học chứa thời điểm $now), gom theo ngày.
 * - upcoming: từ ngày hôm nay trở đi, ngày gần nhất trước.
 * - past: trước ngày hôm nay, ngày mới nhất trước (trang hiển thị thu gọn ở cuối).
 * Trong một ngày: mục có tiết xếp theo số tiết, mục không có tiết xếp cuối.
 * Chỉ đọc. Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class HomeworkService
{
    /** @return array{upcoming: list<HomeworkDay>, past: list<HomeworkDay>} */
    public function forStudent(Student $student, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $empty = ['upcoming' => [], 'past' => []];

        $classId = ClassStudent::query()
            ->where('student_id', $student->id)
            ->whereHas('academicYear', fn ($year) => $year
                ->whereDate('start_date', '<=', $now)
                ->whereDate('end_date', '>=', $now))
            ->value('class_id');

        if ($classId === null) {
            return $empty;
        }

        $homeworks = Homework::query()
            ->where('class_id', $classId)
            ->with([
                'subject:id,name',
                'teacher:id,full_name',
                'period:id,number,start_time,end_time',
            ])
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();

        if ($homeworks->isEmpty()) {
            return $empty;
        }

        $today = $now->copy()->startOfDay();
        $upcoming = [];
        $past = [];

        foreach ($homeworks->groupBy(fn (Homework $homework): string => $homework->due_at->format('Y-m-d')) as $items) {
            $sorted = $items
                ->sortBy(fn (Homework $homework): int => $homework->period?->number ?? PHP_INT_MAX)
                ->values();

            $date = $sorted->first()->due_at->copy()->startOfDay();
            $day = new HomeworkDay($date, $sorted->map(fn (Homework $homework): HomeworkItem => $this->item($homework))->all());

            if ($date->gte($today)) {
                $upcoming[] = $day;
            } else {
                $past[] = $day;
            }
        }

        return ['upcoming' => $upcoming, 'past' => array_reverse($past)];
    }

    private function item(Homework $homework): HomeworkItem
    {
        return new HomeworkItem(
            $homework->id,
            $homework->kind,
            $homework->title,
            $homework->description,
            $homework->subject->name,
            $homework->teacher->full_name,
            $homework->due_at,
            $homework->period?->number,
            $homework->period ? substr((string) $homework->period->start_time, 0, 5) : null,
            $homework->period ? substr((string) $homework->period->end_time, 0, 5) : null,
        );
    }
}