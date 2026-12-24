<?php

namespace App\Services\Admin;

use App\Enums\AcademicRating;
use App\Enums\CommentOutcome;
use App\Enums\ConductLevel;
use App\Models\CommentResult;
use App\Models\ConductRating;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Analysis\InsightDetector;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\StudentReportService;
use App\Services\Grading\GradeCalculator;
use App\Services\Homeroom\AcademicClassifier;
use App\Services\Homeroom\HomeroomClassService;

/**
 * Phân tích học tập toàn trường (hoặc một khối) trong một học kỳ, chỉ đọc, chỉ từ điểm ĐÃ CÔNG BỐ.
 * Dùng đúng các lớp tính của trang chủ nhiệm (StudentReportService, AcademicClassifier, InsightDetector) nên số liệu
 * hai nơi khớp nhau, nhưng nạp điểm MỘT lượt cho cả trường thay vì từng lớp.
 * Rèn luyện chỉ tính đánh giá GVCN đã chốt. Kết quả không chứa tên hay mã học sinh.
 */
final class SchoolAnalysisService
{
    /** @var array<int, list<SemesterReport>> theo id học sinh, giữ trong một yêu cầu để dùng lại cho mọi học kỳ */
    private array $reports = [];

    public function __construct(
        private readonly HomeroomClassService $homeroom,
        private readonly StudentReportService $reportService,
    ) {}

    /** @return array<string, mixed> */
    public function build(int $schoolId, Semester $semester, ?int $grade = null): array
    {
        $classes = SchoolClass::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $semester->academic_year_id)
            ->when($grade !== null, fn ($query) => $query->where('grade_level', $grade))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $ratings = array_fill_keys(array_column(AcademicRating::cases(), 'value'), 0);
        $grades = [];
        $subjects = [];
        $classRows = [];
        $overalls = [];
        $studentIds = [];
        $students = 0;
        $atRisk = 0;

        $members = [];
        foreach ($classes as $class) {
            $members[$class->id] = $this->homeroom->studentsOf($class);
        }

        $all = collect($members)->flatten(1);
        $missing = $all->reject(fn ($student): bool => isset($this->reports[$student->id]));
        $this->reports += $this->reportService->reportsForMany($missing);

        // Số môn nhận xét Chưa đạt của từng em.
        $failed = CommentResult::query()
            ->published()
            ->where('semester_id', $semester->id)
            ->where('result', CommentOutcome::Fail->value)
            ->whereIn('student_id', $all->pluck('id')->all())
            ->get()
            ->countBy('student_id');

        $classifier = AcademicClassifier::fromConfig();
        $detector = InsightDetector::fromConfig();
        $passTenths = (int) str_replace('.', '', (string) config('grading.analysis.pass_score'));

        foreach ($classes as $class) {
            $risk = 0;
            $level = (int) $class->grade_level;
            $grades[$level] ??= ['students' => 0, 'overalls' => [], 'ratings' => array_fill_keys(array_keys($ratings), 0)];

            $classOveralls = [];
            $good = 0;
            $rated = 0;
            $below = 0;

            foreach ($members[$class->id] as $student) {
                $studentIds[] = (int) $student->id;

                [$report, $previous] = $this->reportOf((int) $student->id, $semester);

                if ($report === null) {
                    continue;
                }

                $risk += $detector->detect($report, $previous) === [] ? 0 : 1;

                if ($report->overall !== null) {
                    $classOveralls[] = $report->overall;
                    $overalls[] = $report->overall;
                    $grades[$level]['overalls'][] = $report->overall;
                }

                $rating = $report->subjects === [] ? null : $classifier->classify(
                    array_map(fn ($subject): string => $subject->average, $report->subjects),
                    (int) $failed->get($student->id, 0),
                );

                if ($rating !== null) {
                    $rated++;
                    $good += in_array($rating, [AcademicRating::Tot, AcademicRating::Kha], true) ? 1 : 0;
                    $ratings[$rating->value]++;
                    $grades[$level]['ratings'][$rating->value]++;
                }

                $hasBelow = false;
                foreach ($report->subjects as $subject) {
                    $isBelow = (int) str_replace('.', '', $subject->average) < $passTenths;
                    $hasBelow = $hasBelow || $isBelow;
                    $subjects[$subject->subjectId] ??= ['name' => $subject->subjectName, 'values' => [], 'below' => 0];
                    $subjects[$subject->subjectId]['values'][] = $subject->average;
                    $subjects[$subject->subjectId]['below'] += $isBelow ? 1 : 0;
                }
                $below += $hasBelow ? 1 : 0;
            }

            $count = count($members[$class->id]);
            $students += $count;
            $atRisk += $risk;
            $grades[$level]['students'] += $count;

            $classRows[] = [
                'name' => $class->name,
                'grade' => $level,
                'students' => $count,
                'average' => $this->average($classOveralls),
                'good_percent' => $this->percent($good, $rated),
                'below' => $below,
                'at_risk' => $risk,
            ];
        }

        $subjectRows = [];
        foreach ($subjects as $subject) {
            $subjectRows[] = [
                'name' => $subject['name'],
                'average' => $this->average($subject['values']),
                'students' => count($subject['values']),
                'below' => $subject['below'],
                'below_percent' => $this->percent($subject['below'], count($subject['values'])),
            ];
        }
        // Môn yếu nhất xếp trước để quản trị thấy ngay.
        usort($subjectRows, fn (array $a, array $b): int => [(float) $a['average'], $a['name']] <=> [(float) $b['average'], $b['name']]);

        ksort($grades);
        foreach ($grades as $level => $data) {
            $grades[$level] = [
                'students' => $data['students'],
                'average' => $this->average($data['overalls']),
                'ratings' => $data['ratings'],
            ];
        }

        return [
            'students' => $students,
            'classCount' => $classes->count(),
            'average' => $this->average($overalls),
            'withoutScores' => $students - count($overalls),
            'rated' => array_sum($ratings),
            'atRisk' => $atRisk,
            'ratings' => $ratings,
            'conduct' => $this->conduct($schoolId, $semester, $studentIds),
            'grades' => $grades,
            'subjects' => $subjectRows,
            'classes' => $classRows,
        ];
    }

    /**
     * ĐTB của phạm vi đang xem qua từng học kỳ trong năm.
     *
     * @param iterable<Semester> $semesters
     * @return list<array{number: int, average: ?string}>
     */
    public function trend(int $schoolId, iterable $semesters, ?int $grade, int $currentId, ?string $currentAverage): array
    {
        $rows = [];
        foreach ($semesters as $semester) {
            $rows[] = [
                'number' => (int) $semester->number,
                'average' => (int) $semester->id === $currentId
                    ? $currentAverage
                    : $this->build($schoolId, $semester, $grade)['average'],
            ];
        }

        return $rows;
    }

    /** @return array{0: ?SemesterReport, 1: ?SemesterReport} học kỳ đang xem và học kỳ liền trước có điểm */
    private function reportOf(int $studentId, Semester $semester): array
    {
        $list = $this->reports[$studentId] ?? [];

        foreach ($list as $i => $report) {
            if ((int) $report->semester->id === (int) $semester->id) {
                return [$report, $i > 0 ? $list[$i - 1] : null];
            }
        }

        return [null, null];
    }

    /**
     * @param list<int> $studentIds
     * @return array<string, int>
     */
    private function conduct(int $schoolId, Semester $semester, array $studentIds): array
    {
        $result = array_fill_keys(array_column(ConductLevel::cases(), 'value'), 0);

        ConductRating::query()
            ->where('school_id', $schoolId)
            ->where('semester_id', $semester->id)
            ->whereNotNull('published_at')
            ->whereIn('student_id', $studentIds)
            ->get(['level'])
            ->each(function (ConductRating $rating) use (&$result): void {
                $result[$rating->level->value]++;
            });

        return $result;
    }

    /** @param list<string> $values */
    private function average(array $values): ?string
    {
        return GradeCalculator::fromConfig()->overallAverage($values);
    }

    private function percent(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round($part / $whole * 100) : 0;
    }
}
