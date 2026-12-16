<?php

namespace App\Services\Homeroom;

use App\Enums\AcademicRating;
use App\Enums\CommentOutcome;
use App\Models\CommentResult;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\StudentReportService;
use App\Services\Grading\GradeCalculator;
use InvalidArgumentException;

/**
 * Báo cáo kết quả học tập của cả lớp trong một học kỳ, chỉ từ điểm ĐÃ CÔNG BỐ.
 * Nạp điểm theo lô (StudentReportService::reportsForMany), mọi phép tính điểm đi qua GradeCalculator.
 * Không kiểm quyền: quyền do route (SchoolClassPolicy::manageHomeroom).
 */
final class ClassReportService
{
    public function __construct(
        private readonly ?HomeroomClassService $homeroom = null,
        private readonly ?StudentReportService $reports = null,
        private readonly ?AcademicClassifier $classifier = null,
    ) {}

    /**
     * @return array{
     *   rows: list<array{student: Student, overall: ?string, provisional: bool, rating: ?AcademicRating, below_pass: int, subject_count: int}>,
     *   summary: array{student_count: int, rated_count: int, without_scores: int, class_average: ?string, provisional: bool, below_pass_students: int, distribution: array<string, int>}
     * }
     */
    public function build(SchoolClass $class, Semester $semester): array
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $students = ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
        $reports = ($this->reports ?? new StudentReportService())->reportsForMany($students);
        $classifier = $this->classifier ?? AcademicClassifier::fromConfig();
        $passTenths = (int) str_replace('.', '', (string) config('grading.analysis.pass_score'));

        $failed = CommentResult::query()
            ->published()
            ->where('semester_id', $semester->id)
            ->where('result', CommentOutcome::Fail->value)
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->countBy('student_id');

        $rows = [];

        foreach ($students as $student) {
            $report = $this->reportOf($reports[$student->id] ?? [], $semester);
            $averages = $report === null ? [] : array_map(fn ($subject): string => $subject->average, $report->subjects);

            $rows[] = [
                'student' => $student,
                'overall' => $report?->overall,
                'provisional' => $report?->provisional ?? false,
                'rating' => $report === null ? null : $classifier->classify($averages, (int) $failed->get($student->id, 0)),
                'below_pass' => count(array_filter($averages, fn (string $average): bool => (int) str_replace('.', '', $average) < $passTenths)),
                'subject_count' => count($averages),
            ];
        }

        return ['rows' => $rows, 'summary' => $this->summary($rows)];
    }

    /** @param list<SemesterReport> $reports */
    private function reportOf(array $reports, Semester $semester): ?SemesterReport
    {
        foreach ($reports as $report) {
            if ($report->semester->id === $semester->id) {
                return $report;
            }
        }

        return null;
    }

    /**
     * @param list<array{student: Student, overall: ?string, provisional: bool, rating: ?AcademicRating, below_pass: int, subject_count: int}> $rows
     * @return array{student_count: int, rated_count: int, without_scores: int, class_average: ?string, provisional: bool, below_pass_students: int, distribution: array<string, int>}
     */
    private function summary(array $rows): array
    {
        $distribution = [];
        foreach (AcademicRating::cases() as $case) {
            $distribution[$case->value] = 0;
        }

        $overalls = [];
        $rated = 0;

        foreach ($rows as $row) {
            if ($row['overall'] !== null) {
                $overalls[] = $row['overall'];
            }
            if ($row['rating'] !== null) {
                $distribution[$row['rating']->value]++;
                $rated++;
            }
        }

        return [
            'student_count' => count($rows),
            'rated_count' => $rated,
            'without_scores' => count($rows) - count($overalls),
            'class_average' => GradeCalculator::fromConfig()->overallAverage($overalls),
            'provisional' => in_array(true, array_column($rows, 'provisional'), true),
            'below_pass_students' => count(array_filter($rows, fn (array $row): bool => $row['below_pass'] > 0)),
            'distribution' => $distribution,
        ];
    }
}