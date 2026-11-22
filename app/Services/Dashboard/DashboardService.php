<?php

namespace App\Services\Dashboard;
use App\Services\Analysis\Insight;
use App\Services\Analysis\InsightDetector;
use App\Models\ClassStudent;
use App\Models\Student;
use Carbon\CarbonInterface;

/**
 * Xếp kết quả của StudentReportService thành dữ liệu cho trang Tổng quan của học sinh.
 * Không tính điểm ở đây (mọi phép tính điểm do GradeCalculator qua StudentReportService),
 * chỉ chọn kỳ hiển thị, so sánh với kỳ trước và dựng bộ lọc, biểu đồ.
 * Không kiểm quyền: quyền xem do route (can:view,student).
 *
 * Mảng trả về có các khóa: has_data, student, date, notifications, semester, years, terms, kpis, trend, alerts.
 * Khối chưa có dữ liệu thật (lịch học, mục tiêu, tổ hợp) do view tự hiện "Chưa có dữ liệu".
 */
final class DashboardService
{
    private const WEEKDAYS = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

        public function __construct(
        private readonly StudentReportService $reports,
        private readonly ?InsightDetector $insights = null,
    ) {}

    /**
     * @param int|null $requestedSemesterId kỳ học sinh chọn; không thuộc danh sách kỳ có điểm thì bỏ qua
     * @return array<string, mixed>
     */
    public function build(Student $student, ?int $requestedSemesterId = null, ?CarbonInterface $today = null): array
    {
        $today ??= now();

        $reports = $this->reports->reports($student);
        $index = $this->pickIndex($reports, $requestedSemesterId);
        $current = $index === null ? null : $reports[$index];
        $previous = ($index === null || $index === 0) ? null : $reports[$index - 1];
        $filters = $this->filters($reports, $current);

        return [
            'has_data' => $current !== null,
            'student' => $this->studentInfo($student, $current),
            'date' => self::WEEKDAYS[$today->dayOfWeek].', '.$today->format('d/m/Y'),
            'notifications' => 0,
            'semester' => $current === null ? null : [
                'id' => $current->semester->id,
                'label' => "Học kỳ {$current->semester->number} · {$current->semester->academicYear->name}",
                'provisional' => $current->provisional,
            ],
            'years' => $filters['years'],
            'terms' => $filters['terms'],
            'kpis' => $this->kpis($current, $previous),
            'trend' => $this->trend($reports),
            'alerts' => $current === null ? [] : $this->alerts($current, $previous),
        ];
    }

        /**
     * Những môn cần quan tâm của kỳ đang xem (so với kỳ liền trước nếu có).
     *
     * @return list<array{kind: string, level: string, label: string, message: string, subject_id: int}>
     */
    private function alerts(SemesterReport $current, ?SemesterReport $previous): array
    {
        $detector = $this->insights ?? InsightDetector::fromConfig();

        return array_map(
            fn (Insight $insight): array => [
                'kind' => $insight->kind->value,
                'level' => $insight->kind->level(),
                'label' => $insight->kind->label(),
                'message' => $insight->message(),
                'subject_id' => $insight->subjectId,
            ],
            $detector->detect($current, $previous),
        );
    }
    /** @param list<SemesterReport> $reports */
    private function pickIndex(array $reports, ?int $requestedSemesterId): ?int
    {
        if ($reports === []) {
            return null;
        }

        if ($requestedSemesterId !== null) {
            foreach ($reports as $index => $report) {
                if ($report->semester->id === $requestedSemesterId) {
                    return $index;
                }
            }
        }

        return array_key_last($reports);
    }

    /** @return array{name: string, code: string, class: string, initials: string} */
    private function studentInfo(Student $student, ?SemesterReport $current): array
    {
        return [
            'name' => $student->full_name,
            'code' => $student->student_code,
            'class' => $this->className($student, $current),
            'initials' => $this->initials($student->full_name),
        ];
    }

    /** Lớp của kỳ đang xem; chưa có kỳ nào thì lấy lớp của năm học hiện tại. */
    private function className(Student $student, ?SemesterReport $current): string
    {
        $query = ClassStudent::query()->where('student_id', $student->id);

        if ($current !== null) {
            $query->where('academic_year_id', $current->semester->academic_year_id);
        } else {
            $query->whereHas('academicYear', fn ($year) => $year->where('is_current', true));
        }

        return $query->with('schoolClass:id,name')->first()?->schoolClass->name ?? '';
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '';
        }

        $first = mb_substr($words[0], 0, 1);
        $last = mb_substr($words[array_key_last($words)], 0, 1);

        return mb_strtoupper(count($words) > 1 ? $first.$last : $first);
    }

    /**
     * Năm học (mới nhất trước) và học kỳ của năm đang xem, dạng liên kết tới một kỳ có điểm.
     *
     * @param list<SemesterReport> $reports
     * @return array{years: list<array<string, mixed>>, terms: list<array<string, mixed>>}
     */
    private function filters(array $reports, ?SemesterReport $current): array
    {
        if ($current === null) {
            return ['years' => [], 'terms' => []];
        }

        $currentYearId = (int) $current->semester->academic_year_id;
        $years = [];
        $terms = [];

        foreach ($reports as $report) {
            $semester = $report->semester;
            $yearId = (int) $semester->academic_year_id;
            $inCurrentYear = $yearId === $currentYearId;

            // Báo cáo xếp cũ trước nên kỳ sau ghi đè kỳ trước: năm khác dẫn tới kỳ mới nhất của năm đó.
            $years[$yearId] = [
                'label' => $semester->academicYear->name,
                'semester_id' => $inCurrentYear ? $current->semester->id : $semester->id,
                'active' => $inCurrentYear,
            ];

            if ($inCurrentYear) {
                $terms[] = [
                    'label' => "Học kỳ {$semester->number}",
                    'semester_id' => $semester->id,
                    'active' => $semester->id === $current->semester->id,
                ];
            }
        }

        return ['years' => array_reverse(array_values($years)), 'terms' => $terms];
    }

    /** @return list<array<string, mixed>> */
    private function kpis(?SemesterReport $current, ?SemesterReport $previous): array
    {
        $subjects = $current?->subjects ?? [];
        $highest = null;
        $lowest = null;

        foreach ($subjects as $subject) {
            if ($highest === null || self::tenths($subject->average) > self::tenths($highest->average)) {
                $highest = $subject;
            }
            if ($lowest === null || self::tenths($subject->average) < self::tenths($lowest->average)) {
                $lowest = $subject;
            }
        }

        // Chỉ một môn thì "thấp nhất" trùng "cao nhất", không có ý nghĩa.
        if (count($subjects) < 2) {
            $lowest = null;
        }

        return [
            $this->kpi('Điểm trung bình', 'chart', '', $current?->overall, null, $previous?->overall, $current?->provisional ?? false),
            $this->kpi('Môn cao nhất', 'trophy', 't-ok', $highest?->average, $highest?->subjectName, $this->previousAverage($previous, $highest), $highest?->provisional ?? false),
            $this->kpi('Môn thấp nhất', 'warn', 't-am', $lowest?->average, $lowest?->subjectName, $this->previousAverage($previous, $lowest), $lowest?->provisional ?? false),
        ];
    }

    private function previousAverage(?SemesterReport $previous, ?SubjectAverage $subject): ?string
    {
        if ($previous === null || $subject === null) {
            return null;
        }

        foreach ($previous->subjects as $candidate) {
            if ($candidate->subjectId === $subject->subjectId) {
                return $candidate->average;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function kpi(
        string $label,
        string $icon,
        string $tile,
        ?string $value,
        ?string $subjectName,
        ?string $previousValue,
        bool $provisional,
    ): array {
        if ($value === null) {
            return ['label' => $label, 'value' => null, 'icon' => $icon, 'tile' => $tile, 'dir' => null, 'note' => 'Chưa có dữ liệu'];
        }

        [$dir, $text] = $this->compare($value, $previousValue);

        return [
            'label' => $label,
            'value' => $value,
            'icon' => $icon,
            'tile' => $tile,
            'dir' => $dir,
            'note' => ($subjectName !== null ? "{$subjectName} · " : '').$text.($provisional ? ' · tạm tính' : ''),
        ];
    }

    /** @return array{0: 'up'|'down'|null, 1: string} */
    private function compare(string $value, ?string $previousValue): array
    {
        if ($previousValue === null) {
            return [null, 'Chưa có học kỳ trước để so sánh'];
        }

        $diff = self::tenths($value) - self::tenths($previousValue);

        if ($diff === 0) {
            return [null, 'Không đổi so với học kỳ trước'];
        }

        $amount = sprintf('%d,%d', intdiv(abs($diff), 10), abs($diff) % 10);

        return $diff > 0
            ? ['up', "Tăng {$amount} so với học kỳ trước"]
            : ['down', "Giảm {$amount} so với học kỳ trước"];
    }

    /**
     * @param list<SemesterReport> $reports
     * @return array{labels: list<list<string>>, values: list<float>, goal: null, has_provisional: bool}
     */
    private function trend(array $reports): array
    {
        $labels = [];
        $values = [];
        $provisional = false;

        foreach ($reports as $report) {
            if ($report->overall === null) {
                continue;
            }

            $grade = $report->gradeLevel === null
                ? $report->semester->academicYear->name
                : "Lớp {$report->gradeLevel}";

            $labels[] = ['HK'.$report->semester->number, $grade.($report->provisional ? '*' : '')];
            $values[] = (float) $report->overall;
            $provisional = $provisional || $report->provisional;
        }

        // Chưa có mục tiêu thật (Thẻ 6): goal là null, biểu đồ không vẽ đường mục tiêu.
        return ['labels' => $labels, 'values' => $values, 'goal' => null, 'has_provisional' => $provisional];
    }

    /** ĐTB luôn có dạng "8.3" (GradeCalculator), nên bỏ dấu chấm là ra số phần mười. */
    private static function tenths(string $average): int
    {
        return (int) str_replace('.', '', $average);
    }
}