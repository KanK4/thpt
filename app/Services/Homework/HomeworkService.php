<?php

namespace App\Services\Homework;

use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\Student;
use Carbon\CarbonInterface;

/**
 * Bài tập của lớp học sinh (năm học chứa thời điểm $now), chia thành "sắp đến hạn" và "đã quá hạn".
 * - Sắp đến hạn: hạn nộp từ $now trở đi, hạn gần nhất trước, kể cả bài đã hoàn thành (có cờ completed).
 * - Đã quá hạn: hạn nộp trước $now và chưa hoàn thành, bài mới quá hạn trước. Bài quá hạn đã hoàn thành không hiện.
 * Chỉ đọc. Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class HomeworkService
{
    /** @return array{upcoming: list<HomeworkItem>, overdue: list<HomeworkItem>} */
    public function forStudent(Student $student, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $empty = ['upcoming' => [], 'overdue' => []];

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
            ->orderBy('due_at')
            ->with(['subject:id,name', 'teacher:id,full_name'])
            ->get();

        if ($homeworks->isEmpty()) {
            return $empty;
        }

        $done = HomeworkStatus::query()
            ->where('student_id', $student->id)
            ->whereIn('homework_id', $homeworks->modelKeys())
            ->whereNotNull('completed_at')
            ->pluck('homework_id')
            ->flip();

        $upcoming = [];
        $overdue = [];

        foreach ($homeworks as $homework) {
            $completed = $done->has($homework->id);

            if ($homework->due_at->gte($now)) {
                $upcoming[] = $this->item($homework, $completed);
            } elseif (! $completed) {
                $overdue[] = $this->item($homework, false);
            }
        }

        return ['upcoming' => $upcoming, 'overdue' => array_reverse($overdue)];
    }

    private function item(Homework $homework, bool $completed): HomeworkItem
    {
        return new HomeworkItem(
            $homework->id,
            $homework->title,
            $homework->description,
            $homework->subject->name,
            $homework->teacher->full_name,
            $homework->due_at,
            $completed,
        );
    }
}