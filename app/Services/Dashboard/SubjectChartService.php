<?php

namespace App\Services\Dashboard;

use App\Models\Student;

/**
 * Dữ liệu biểu đồ trang Phân tích: so sánh các môn của kỳ đang xem và xu hướng từng môn qua các kỳ.
 * ĐTB lấy nguyên từ StudentReportService (chỉ điểm đã công bố), không tính lại.
 * "Môn mạnh" / "Môn cần cải thiện" là so giữa các môn của CHÍNH học sinh: tối đa 3 môn cao nhất và 3 môn thấp nhất.
 * Chỉ đọc, KHÔNG kiểm quyền (quyền do route can:view,student).
 */
final class SubjectChartService
{
    private const PICK = 3;

    public function __construct(private readonly StudentReportService $reports) {}

    /**
     * @return array{
     *   compare: list<array{id: int, name: string, average: string, provisional: bool, rank: 'strong'|'weak'|null}>,
     *   trends: list<array<string, mixed>>,
     *   scale: array{min: int, max: int}
     * }
     */
    public function build(Student $student, ?int $semesterId): array
    {
        $reports = $this->reports->reports($student);

        return [
            'compare' => $this->compare($reports, $semesterId),
            'trends' => $this->trends($reports),
            'scale' => $this->scale($reports),
        ];
    }

    /** @param list<SemesterReport> $reports */
    private function compare(array $reports, ?int $semesterId): array
    {
        $current = null;
        foreach ($reports as $report) {
            if ((int) $report->semester->id === $semesterId) {
                $current = $report;
            }
        }

        if ($current === null) {
            return [];
        }

        $subjects = $current->subjects;
        usort($subjects, fn (SubjectAverage $a, SubjectAverage $b): int => (float) $b->average <=> (float) $a->average);

        // Ít môn thì chia đôi, để một môn không vừa mạnh vừa yếu.
        $pick = min(self::PICK, intdiv(count($subjects), 2));
        $last = count($subjects) - 1;
        // Mọi môn bằng điểm nhau thì không có môn nào mạnh hay yếu hơn.
        $flat = $subjects === [] || $subjects[0]->average === $subjects[$last]->average;

        $rows = [];
        foreach ($subjects as $i => $subject) {
            $rows[] = [
                'id' => $subject->subjectId,
                'name' => $subject->subjectName,
                'average' => $subject->average,
                'provisional' => $subject->provisional,
                'rank' => $flat ? null : ($i < $pick ? 'strong' : ($i > $last - $pick ? 'weak' : null)),
            ];
        }

        return $rows;
    }

    /**
     * Mỗi môn một chuỗi điểm theo các kỳ (cũ trước). 'change' so hai kỳ gần nhất môn đó có điểm.
     *
     * @param list<SemesterReport> $reports
     */
    private function trends(array $reports): array
    {
        $trends = [];

        foreach (array_values($reports) as $index => $report) {
            $grade = $report->gradeLevel === null ? $report->semester->academicYear->name : "Lớp {$report->gradeLevel}";

            foreach ($report->subjects as $subject) {
                $trends[$subject->subjectId] ??= ['name' => $subject->subjectName, 'points' => [], 'change' => null];
                $trends[$subject->subjectId]['points'][] = [
                    'index' => $index,
                    'label' => "{$grade} · HK{$report->semester->number}",
                    'average' => $subject->average,
                    'provisional' => $subject->provisional,
                ];
            }
        }

        ksort($trends);

        foreach ($trends as &$trend) {
            $count = count($trend['points']);
            if ($count >= 2) {
                $trend['change'] = round((float) $trend['points'][$count - 1]['average'] - (float) $trend['points'][$count - 2]['average'], 1);
            }
        }
        unset($trend);

        return array_values($trends);
    }

    /**
     * Một thang dọc chung cho mọi môn để so được giữa các ô.
     *
     * @param list<SemesterReport> $reports
     */
    private function scale(array $reports): array
    {
        $values = [];
        foreach ($reports as $report) {
            foreach ($report->subjects as $subject) {
                $values[] = (float) $subject->average;
            }
        }

        if ($values === []) {
            return ['min' => 0, 'max' => 10];
        }

        return ['min' => max(0, (int) floor(min($values) - 0.5)), 'max' => min(10, (int) ceil(max($values) + 0.5))];
    }
}
