<?php

namespace App\Services\Subject;

use App\Enums\CommentOutcome;
use App\Enums\InsightKind;
use App\Enums\SubjectType;
use App\Models\CommentResult;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Services\Analysis\InsightDetector;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\StudentReportService;
use App\Services\Dashboard\SubjectAverage;
use App\Services\Grading\GradeCalculator;
use App\Services\Homeroom\HomeroomClassService;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Thống kê MỘT môn của MỘT lớp (một phân công giảng dạy) trong một học kỳ, chỉ từ điểm ĐÃ CÔNG BỐ.
 * Môn tính điểm: ĐTB môn, phân bố 5 khoảng, so sánh các học kỳ, danh sách dưới mức đạt, cảnh báo sớm.
 * Môn nhận xét: đếm Đạt, Chưa đạt, Chưa có. Mọi phép tính điểm đi qua GradeCalculator và InsightDetector.
 * Không kiểm quyền: quyền do route (can:view,assignment).
 */
final class SubjectStatsService
{
    /** Khoảng phân bố theo phần mười: [nhãn, từ (gồm), đến (không gồm)]. */
    private const BUCKETS = [
        ['Dưới 3,5', 0, 35],
        ['Từ 3,5 đến dưới 5,0', 35, 50],
        ['Từ 5,0 đến dưới 6,5', 50, 65],
        ['Từ 6,5 đến dưới 8,0', 65, 80],
        ['Từ 8,0 trở lên', 80, 101],
    ];

    public function __construct(
        private readonly ?HomeroomClassService $homeroom = null,
        private readonly ?StudentReportService $reports = null,
        private readonly ?InsightDetector $detector = null,
    ) {}

    /**
     * @param Collection<int, Semester> $semesters các học kỳ của năm học của lớp
     * @return array<string, mixed> kind = 'score' hoặc 'comment'
     */
    public function build(TeachingAssignment $assignment, Semester $semester, Collection $semesters): array
    {
        $class = $assignment->schoolClass;
        $subject = $assignment->subject;

        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $students = ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);

        return $subject->type === SubjectType::Commented
            ? $this->commented((int) $subject->id, $students, $semester, $semesters)
            : $this->scored((int) $subject->id, $students, $semester, $semesters);
    }

    private function scored(int $subjectId, Collection $students, Semester $semester, Collection $semesters): array
    {
        $reports = ($this->reports ?? new StudentReportService())->reportsForMany($students);
        $detector = $this->detector ?? InsightDetector::fromConfig();
        $calculator = GradeCalculator::fromConfig();
        $passTenths = self::tenths((string) config('grading.analysis.pass_score'));

        $current = [];
        $bySemester = [];
        $alerts = [];

        foreach ($students as $student) {
            $list = $reports[$student->id] ?? [];

            foreach ($list as $index => $report) {
                $mine = $this->subjectOf($report, $subjectId);

                if ($mine === null) {
                    continue;
                }

                $bySemester[$report->semester->id][] = $mine->average;

                if ((int) $report->semester->id !== (int) $semester->id) {
                    continue;
                }

                $current[$student->id] = ['student' => $student, 'item' => $mine];

                // Cảnh báo của riêng môn này: chỉ đưa vào bộ dò báo cáo có đúng một môn.
                $previous = $index > 0 ? $list[$index - 1] : null;
                $before = $previous === null ? null : $this->subjectOf($previous, $subjectId);

                $insights = $detector->detect(
                    $this->only($report, $mine),
                    $before === null ? null : $this->only($previous, $before),
                );

                if ($insights !== []) {
                    $alerts[] = [
                        'student' => $student,
                        'kind' => $insights[0]->kind,
                        'label' => self::kindLabel($insights[0]->kind),
                        'average' => $mine->average,
                        'previous' => $before?->average,
                        'provisional' => $mine->provisional,
                    ];
                }
            }
        }

        $below = [];
        foreach ($current as $row) {
            if (self::tenths($row['item']->average) < $passTenths) {
                $below[] = [
                    'student' => $row['student'],
                    'average' => $row['item']->average,
                    'provisional' => $row['item']->provisional,
                ];
            }
        }
        usort($below, fn (array $a, array $b): int => [self::tenths($a['average']), $a['student']->student_code]
            <=> [self::tenths($b['average']), $b['student']->student_code]);

        usort($alerts, fn (array $a, array $b): int => [$a['kind']->priority(), $a['student']->student_code]
            <=> [$b['kind']->priority(), $b['student']->student_code]);

        $scored = count($current);
        $distribution = [];
        foreach (self::BUCKETS as [$label, $from, $to]) {
            $count = count(array_filter($current, fn (array $row): bool => self::tenths($row['item']->average) >= $from
                && self::tenths($row['item']->average) < $to));
            $distribution[] = [
                'label' => $label,
                'count' => $count,
                'percent' => $scored === 0 ? 0 : (int) round($count * 100 / $scored),
            ];
        }

        $comparison = [];
        foreach ($semesters as $item) {
            $averages = $bySemester[$item->id] ?? [];
            $comparison[] = [
                'semester' => $item,
                'average' => $calculator->overallAverage($averages),
                'count' => count($averages),
            ];
        }

        return [
            'kind' => 'score',
            'student_count' => $students->count(),
            'scored_count' => $scored,
            'average' => $calculator->overallAverage(array_map(fn (array $row): string => $row['item']->average, array_values($current))),
            'provisional' => in_array(true, array_map(fn (array $row): bool => $row['item']->provisional, $current), true),
            'below_count' => count($below),
            'distribution' => $distribution,
            'comparison' => $comparison,
            'below' => $below,
            'alerts' => $alerts,
        ];
    }

    private function commented(int $subjectId, Collection $students, Semester $semester, Collection $semesters): array
    {
        $results = CommentResult::query()
            ->published()
            ->where('subject_id', $subjectId)
            ->whereIn('semester_id', $semesters->pluck('id')->all())
            ->whereIn('student_id', $students->modelKeys())
            ->get();

        $count = fn (Collection $rows, CommentOutcome $outcome): int => $rows
            ->filter(fn (CommentResult $row): bool => $this->outcome($row) === $outcome->value)
            ->count();

        $mine = $results->where('semester_id', $semester->id)->keyBy('student_id');

        $failed = [];
        foreach ($students as $student) {
            $row = $mine->get($student->id);
            if ($row !== null && $this->outcome($row) === CommentOutcome::Fail->value) {
                $failed[] = $student;
            }
        }

        $pass = $count($mine, CommentOutcome::Pass);

        $comparison = [];
        foreach ($semesters as $item) {
            $rows = $results->where('semester_id', $item->id);
            $comparison[] = [
                'semester' => $item,
                'pass' => $count($rows, CommentOutcome::Pass),
                'fail' => $count($rows, CommentOutcome::Fail),
            ];
        }

        return [
            'kind' => 'comment',
            'student_count' => $students->count(),
            'pass' => $pass,
            'fail' => count($failed),
            'none' => $students->count() - $pass - count($failed),
            'failed' => $failed,
            'comparison' => $comparison,
        ];
    }

    private function subjectOf(SemesterReport $report, int $subjectId): ?SubjectAverage
    {
        foreach ($report->subjects as $subject) {
            if ((int) $subject->subjectId === $subjectId) {
                return $subject;
            }
        }

        return null;
    }

    /** Báo cáo chỉ chứa một môn, để InsightDetector chỉ xét môn đó. */
    private function only(SemesterReport $report, SubjectAverage $subject): SemesterReport
    {
        return new SemesterReport($report->semester, $report->gradeLevel, [$subject], $subject->average, $subject->provisional);
    }

    private function outcome(CommentResult $row): string
    {
        return $row->result instanceof CommentOutcome ? $row->result->value : (string) $row->result;
    }

    private static function kindLabel(InsightKind $kind): string
    {
        return match ($kind) {
            InsightKind::BelowPass => 'Dưới mức đạt',
            InsightKind::Declined => 'Điểm giảm',
            InsightKind::NearPass => 'Gần mức đạt',
            default => 'Cần quan tâm',
        };
    }

    private static function tenths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }
}
