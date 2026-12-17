<?php

namespace App\Services\Homeroom;

use App\Enums\CommentOutcome;
use App\Models\CommentResult;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\Dashboard\StudentReportService;
use App\Services\Grading\GradeCalculator;

/**
 * Ma trận điểm cả lớp (học sinh x môn) cho một học kỳ hoặc cả năm, chỉ từ điểm ĐÃ CÔNG BỐ.
 * Cả năm = (HK1 + 2 x HK2) / 3, chỉ tính khi môn có đủ hai học kỳ; môn nhận xét lấy kết quả HK2.
 * Không kiểm quyền: quyền do route (SchoolClassPolicy::manageHomeroom).
 */
final class ClassScoreMatrixService
{
    /**
     * @param list<Semester> $semesters một học kỳ, hoặc các học kỳ của năm khi $isYear
     * @return array{
     *   subjects: array<int, string>,
     *   comment_subjects: array<int, string>,
     *   rows: list<array<string, mixed>>
     * }
     */
    public function build(SchoolClass $class, array $semesters, bool $isYear): array
    {
        $students = (new HomeroomClassService())->studentsOf($class);
        $reports = (new StudentReportService())->reportsForMany($students);
        $classifier = AcademicClassifier::fromConfig();
        $calculator = GradeCalculator::fromConfig();
        $passTenths = $this->tenths((string) config('grading.analysis.pass_score'));

        // Số học kỳ => id học kỳ cần dùng. Cả năm luôn cần đủ HK1 và HK2.
        $ids = [];
        foreach ($semesters as $semester) {
            $ids[(int) $semester->number] = (int) $semester->id;
        }

        $comments = CommentResult::query()
            ->published()
            ->whereIn('semester_id', array_values($ids))
            ->whereIn('student_id', $students->modelKeys())
            ->get();

        // Môn nhận xét cả năm lấy theo HK2.
        if ($isYear) {
            $comments = $comments->where('semester_id', $ids[2] ?? 0);
        }

        $commentSubjects = Subject::query()
            ->whereIn('id', $comments->pluck('subject_id')->unique()->values()->all())
            ->orderBy('id')
            ->pluck('name', 'id')
            ->all();
        $commentsByStudent = $comments->groupBy('student_id');

        $subjects = [];
        $rows = [];

        foreach ($students as $student) {
            $bySemester = [];
            foreach ($reports[$student->id] ?? [] as $report) {
                $number = array_search((int) $report->semester->id, $ids, true);
                if ($number === false) {
                    continue;
                }
                foreach ($report->subjects as $subject) {
                    $subjects[$subject->subjectId] = $subject->subjectName;
                    $bySemester[$subject->subjectId][$number] = $subject;
                }
            }

            $cells = [];
            $incomplete = false;

            foreach ($bySemester as $subjectId => $items) {
                if ($isYear) {
                    if (! isset($items[1], $items[2])) {
                        $incomplete = true;

                        continue;
                    }
                    $average = $this->yearAverage($items[1]->average, $items[2]->average);
                    $provisional = $items[1]->provisional || $items[2]->provisional;
                } else {
                    $item = reset($items);
                    $average = $item->average;
                    $provisional = $item->provisional;
                }

                $cells[$subjectId] = [
                    'average' => $average,
                    'provisional' => $provisional,
                    'below' => $this->tenths($average) < $passTenths,
                ];
            }

            $passed = [];
            $failedCount = 0;
            foreach ($commentsByStudent->get($student->id, collect()) as $comment) {
                $value = $comment->result instanceof CommentOutcome ? $comment->result->value : $comment->result;
                $failed = $value === CommentOutcome::Fail->value;
                $passed[$comment->subject_id] = ! $failed;
                $failedCount += $failed ? 1 : 0;
            }

            $averages = array_values(array_column($cells, 'average'));

            $rows[] = [
                'student' => $student,
                'cells' => $cells,
                'comments' => $passed,
                'overall' => $calculator->overallAverage($averages),
                'provisional' => $incomplete || in_array(true, array_column($cells, 'provisional'), true),
                'rating' => $averages === [] ? null : $classifier->classify($averages, $failedCount),
            ];
        }

        ksort($subjects);

        return ['subjects' => $subjects, 'comment_subjects' => $commentSubjects, 'rows' => $rows];
    }

    /** Tính bằng số nguyên phần mười, làm tròn 0,05 lên. */
    private function yearAverage(string $first, string $second): string
    {
        $one = (int) config('grading.year_weights.semester_1');
        $two = (int) config('grading.year_weights.semester_2');
        $total = $one + $two;
        $sum = $this->tenths($first) * $one + $this->tenths($second) * $two;
        $result = intdiv(2 * $sum + $total, 2 * $total);

        return intdiv($result, 10).'.'.($result % 10);
    }

    private function tenths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }
}
