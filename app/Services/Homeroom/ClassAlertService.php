<?php

namespace App\Services\Homeroom;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Analysis\Insight;
use App\Services\Analysis\InsightDetector;
use App\Services\Dashboard\StudentReportService;
use InvalidArgumentException;

/**
 * Cảnh báo sớm cho cả lớp trong một học kỳ: dùng lại InsightDetector (chỉ điểm đã công bố),
 * so với học kỳ liền trước của từng em. Nạp điểm theo lô, số câu truy vấn không tăng theo sĩ số.
 * Không kiểm quyền: quyền do route (SchoolClassPolicy::manageHomeroom).
 */
final class ClassAlertService
{
    public function __construct(
        private readonly ?HomeroomClassService $homeroom = null,
        private readonly ?StudentReportService $reports = null,
        private readonly ?InsightDetector $detector = null,
    ) {}

    /**
     * @return list<array{student: Student, count: int, top: Insight, insights: list<Insight>}>
     *         chỉ gồm em có ít nhất một cảnh báo; em nặng nhất trước, cùng mức thì nhiều cảnh báo hơn, rồi theo mã
     */
    public function forClass(SchoolClass $class, Semester $semester): array
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $students = ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
        $reports = ($this->reports ?? new StudentReportService())->reportsForMany($students);
        $detector = $this->detector ?? InsightDetector::fromConfig();

        $rows = [];

        foreach ($students as $student) {
            $list = $reports[$student->id] ?? [];
            $index = null;

            foreach ($list as $i => $report) {
                if ($report->semester->id === $semester->id) {
                    $index = $i;

                    break;
                }
            }

            if ($index === null) {
                continue;
            }

            $insights = $detector->detect($list[$index], $index > 0 ? $list[$index - 1] : null);

            if ($insights === []) {
                continue;
            }

            $rows[] = [
                'student' => $student,
                'count' => count($insights),
                'top' => $insights[0],
                'insights' => $insights,
            ];
        }

        usort(
            $rows,
            fn (array $a, array $b): int => [$a['top']->kind->priority(), -$a['count'], $a['student']->student_code]
                <=> [$b['top']->kind->priority(), -$b['count'], $b['student']->student_code],
        );

        return $rows;
    }
}