<?php

namespace App\Services\Goals;

use App\Enums\ScoreSource;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;
use App\Services\Grading\GradeCalculator;

/**
 * Điểm tổ hợp tham khảo cho các tổ hợp học sinh đã chọn, dựa trên SemesterReport (chỉ điểm đã công bố).
 * Mọi phép tính điểm đi qua GradeCalculator. Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class CombinationScoreService
{
    /**
     * @param list<SemesterReport> $reports báo cáo các học kỳ của học sinh, cũ trước (StudentReportService::reports)
     * @return list<CombinationResult> theo mã tổ hợp
     */
    public function forStudent(Student $student, array $reports): array
    {
        $choices = StudentCombination::query()
            ->where('student_id', $student->id)
            ->with('combination.subjects:id,name')
            ->get()
            ->sortBy(fn (StudentCombination $choice): string => $choice->combination->code)
            ->values();

        if ($choices->isEmpty()) {
            return [];
        }

        /** @var array<int, array<int, array<int, SubjectAverage>>> $averages [năm học][số học kỳ][môn] */
        $averages = [];
        foreach ($reports as $report) {
            foreach ($report->subjects as $subject) {
                $averages[$report->semester->academic_year_id][$report->semester->number][$subject->subjectId] = $subject;
            }
        }

        $latestYearId = $reports === [] ? null : (int) $reports[array_key_last($reports)]->semester->academic_year_id;
        $calculator = GradeCalculator::fromConfig();
        $results = [];

        foreach ($choices as $choice) {
            $yearId = $choice->academic_year_id ?? $latestYearId;
            $byTerm = $yearId === null ? [] : ($averages[$yearId] ?? []);

            $parts = [];
            $missing = [];
            $provisional = false;

            foreach ($choice->combination->subjects->sortBy('name') as $subject) {
                $picked = $this->pick($choice->score_source, $byTerm, $subject->id, $calculator);

                if ($picked === null) {
                    $missing[] = $subject->name;

                    continue;
                }

                $parts[] = ['subject_id' => $subject->id, 'name' => $subject->name, 'average' => $picked[0]];
                $provisional = $provisional || $picked[1];
            }

            $results[] = new CombinationResult(
                $choice->combination_id,
                $choice->combination->code,
                $choice->combination->name,
                $choice->score_source,
                $yearId,
                $parts,
                $missing === [] && $parts !== []
                    ? $calculator->combinationTotal(array_column($parts, 'average'))
                    : null,
                $missing,
                $provisional,
            );
        }

        return $results;
    }

    /**
     * ĐTB một môn theo nguồn điểm đã chọn.
     *
     * @param array<int, array<int, SubjectAverage>> $byTerm [số học kỳ][môn]
     * @return array{0: string, 1: bool}|null [ĐTB, tạm tính]; null nếu chưa có điểm
     */
    private function pick(ScoreSource $source, array $byTerm, int $subjectId, GradeCalculator $calculator): ?array
    {
        $first = $byTerm[1][$subjectId] ?? null;
        $second = $byTerm[2][$subjectId] ?? null;

        return match ($source) {
            ScoreSource::Semester1 => $first === null ? null : [$first->average, $first->provisional],
            ScoreSource::Semester2 => $second === null ? null : [$second->average, $second->provisional],
            ScoreSource::Year => ($first === null || $second === null)
                ? null
                : [
                    (string) $calculator->yearAverage($first->average, $second->average),
                    $first->provisional || $second->provisional,
                ],
        };
    }
}