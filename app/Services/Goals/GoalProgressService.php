<?php

namespace App\Services\Goals;

use App\Models\Goal;
use App\Models\Student;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;

/**
 * Tiến độ các mục tiêu học kỳ của một học sinh, dựa trên SemesterReport (chỉ điểm đã công bố).
 * Chỉ xét mục tiêu đúng học kỳ của báo cáo; mục tiêu cả năm (semester_id null) chưa làm.
 * Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class GoalProgressService
{
    private const OVERALL_LABEL = 'Điểm trung bình';

    /** @return list<GoalProgress> ĐTB chung trước, rồi các môn theo tên */
    public function forSemester(Student $student, SemesterReport $report): array
    {
        $goals = Goal::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $report->semester->academic_year_id)
            ->where('semester_id', $report->semester->id)
            ->where('target_value', '>', 0)
            ->with('subject:id,name')
            ->get();

        /** @var array<int, SubjectAverage> $bySubject */
        $bySubject = [];
        foreach ($report->subjects as $subject) {
            $bySubject[$subject->subjectId] = $subject;
        }

        $items = [];

        foreach ($goals as $goal) {
            $target = self::oneDecimal($goal->target_value);

            if ($goal->subject_id === null) {
                $items[] = new GoalProgress($goal->id, null, self::OVERALL_LABEL, $target, $report->overall, $report->provisional);

                continue;
            }

            $average = $bySubject[$goal->subject_id] ?? null;

            $items[] = new GoalProgress(
                $goal->id,
                $goal->subject_id,
                $goal->subject->name,
                $target,
                $average?->average,
                $average?->provisional ?? false,
            );
        }

        usort(
            $items,
            fn (GoalProgress $a, GoalProgress $b): int => [$a->subjectId !== null, $a->label] <=> [$b->subjectId !== null, $b->label],
        );

        return $items;
    }

    /** Đổi "8.00" hoặc "8.25" sang một chữ số thập phân, làm tròn nửa lên ("8.0", "8.3"). */
    private static function oneDecimal(string $value): string
    {
        $hundredths = (int) round(((float) $value) * 100);
        $tenths = intdiv($hundredths + 5, 10);

        return sprintf('%d.%d', intdiv($tenths, 10), $tenths % 10);
    }
}