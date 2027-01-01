<?php

namespace App\Services\Dashboard;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Semester;
use App\Services\Scores\SemesterResolver;
use App\Models\Student;
use App\Services\Analysis\Insight;
use App\Services\Analysis\InsightDetector;
use App\Services\Announcements\AnnouncementService;
use App\Services\Attendance\StudentAttendanceService;
use App\Services\Goals\CombinationResult;
use App\Services\Goals\CombinationScoreService;
use App\Services\Goals\GoalProgress;
use App\Services\Goals\GoalProgressService;
use App\Services\Homeroom\StudentConductService;
use App\Services\Homeroom\StudentHomeroomCommentService;
use App\Services\Timetable\TimetableLesson;
use App\Services\Timetable\TimetableService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;

/**
 * Xếp kết quả của StudentReportService thành dữ liệu cho trang Tổng quan của học sinh.
 * Không tính điểm ở đây (mọi phép tính điểm do GradeCalculator qua StudentReportService),
 * chỉ chọn kỳ hiển thị, so sánh với kỳ trước và dựng bộ lọc, biểu đồ.
 * Không kiểm quyền: quyền xem do route (can:view,student).
 *
 * Mảng trả về có các khóa: has_data, student, date, notifications, semester, years, terms,
 * kpis (mỗi mục có thêm subject, change, provisional bên cạnh note), trend, alerts, goals,
 * combinations, today, conduct (kết quả rèn luyện GVCN đã chốt, xem StudentConductService),
 * attendance, homeroom_comment.
 * Khối chưa có dữ liệu thật do view tự hiện "Chưa có dữ liệu".
 */
final class DashboardService
{
    private const WEEKDAYS = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

    public function __construct(
        private readonly StudentReportService $reports,
        private readonly ?InsightDetector $insights = null,
        private readonly ?GoalProgressService $goalProgress = null,
        private readonly ?CombinationScoreService $combinationScores = null,
        private readonly ?TimetableService $timetable = null,
        private readonly ?AnnouncementService $announcements = null,
        private readonly ?StudentConductService $conduct = null,
        private readonly ?StudentAttendanceService $attendance = null,
        private readonly ?StudentHomeroomCommentService $homeroomComment = null,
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

        // Không chọn kỳ nào: hiện đúng học kỳ theo ngày hôm nay, kể cả khi kỳ đó chưa có điểm.
        if ($current !== null && ! in_array($requestedSemesterId, array_map(fn (SemesterReport $r): int => (int) $r->semester->id, $reports), true)) {
            $semester = SemesterResolver::current(Semester::query()
                ->where('school_id', $student->school_id)
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
                ->with('academicYear')
                ->get(), $today);

            if ($semester !== null) {
                $key = fn (Semester $s): string => $s->academicYear->start_date->toDateString().'-'.$s->number;
                $before = array_values(array_filter($reports, fn (SemesterReport $r): bool => $key($r->semester) < $key($semester)));
                $current = array_values(array_filter($reports, fn (SemesterReport $r): bool => $r->semester->id === $semester->id))[0]
                    ?? new SemesterReport($semester, null, [], null, false);
                $previous = $before === [] ? null : $before[count($before) - 1];
            }
        }
        $filters = $this->filters($student, $reports, $current);
        $goals = $current === null ? [] : $this->goals($student, $current);

        return [
            'has_data' => $current !== null,
            'student' => $this->studentInfo($student, $current),
            'date' => self::WEEKDAYS[$today->dayOfWeek].', '.$today->format('d/m/Y'),
            'notifications' => $this->unreadNotifications(),
            'semester' => $current === null ? null : [
                'id' => $current->semester->id,
                'label' => "Học kỳ {$current->semester->number} · {$current->semester->academicYear->name}",
                'provisional' => $current->provisional,
            ],
            'years' => $filters['years'],
            'terms' => $filters['terms'],
            'kpis' => $this->kpis($current, $previous),
            'trend' => $this->trend($reports, $goals),
            'alerts' => $current === null ? [] : $this->alerts($current, $previous),
            'goals' => $this->goalRows($goals),
            'combinations' => $this->combinations($student, $reports),
            'today' => $this->today($student, $today),
            'conduct' => ($this->conduct ?? new StudentConductService())->forStudent($student, $current?->semester->id),
            'attendance' => ($this->attendance ?? new StudentAttendanceService())->forStudent($student, $current?->semester->id),
            'homeroom_comment' => ($this->homeroomComment ?? new StudentHomeroomCommentService())->forStudent($student, $current?->semester->id),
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

    /** @return list<GoalProgress> */
    private function goals(Student $student, SemesterReport $current): array
    {
        return ($this->goalProgress ?? new GoalProgressService())->forSemester($student, $current);
    }

    /**
     * @param list<GoalProgress> $goals
     * @return list<array<string, mixed>>
     */
    private function goalRows(array $goals): array
    {
        return array_map(fn (GoalProgress $goal): array => [
            'goal_id' => $goal->goalId,
            'subject_id' => $goal->subjectId,
            'label' => $goal->label,
            'target' => $goal->target,
            'current' => $goal->current,
            'provisional' => $goal->provisional,
            'reached' => $goal->reached(),
            'percent' => $goal->percent(),
            'remaining' => $goal->remaining(),
        ], $goals);
    }

    /**
     * @param list<SemesterReport> $reports
     * @return list<array<string, mixed>>
     */
    private function combinations(Student $student, array $reports): array
    {
        $service = $this->combinationScores ?? new CombinationScoreService();

        return array_map(fn (CombinationResult $result): array => [
            'combination_id' => $result->combinationId,
            'code' => $result->code,
            'name' => $result->name,
            'source' => $result->source->value,
            'source_label' => $result->source->label(),
            'parts' => $result->parts,
            'total' => $result->total,
            'max' => CombinationResult::MAX_TOTAL,
            'missing' => $result->missing,
            'provisional' => $result->provisional,
            'complete' => $result->complete(),
        ], $service->forStudent($student, $reports));
    }

    /**
     * Các tiết học của ngày hôm nay (đã áp thay đổi theo ngày). Không phụ thuộc điểm đã công bố.
     *
     * @return list<array<string, mixed>>
     */
    private function today(Student $student, CarbonInterface $today): array
    {
        return array_map(fn (TimetableLesson $lesson): array => [
            'entry_id' => $lesson->entryId,
            'period' => $lesson->periodNumber,
            'start' => $lesson->startTime,
            'end' => $lesson->endTime,
            'subject' => $lesson->subjectName,
            'teacher' => $lesson->teacherName,
            'room' => $lesson->roomName,
            'status' => $lesson->status,
            'status_label' => $lesson->statusLabel(),
            'note' => $lesson->note,
        ], ($this->timetable ?? new TimetableService())->forDay($student, $today));
    }

    /** Số thông báo chưa đọc của người đang đăng nhập (không có người đăng nhập thì 0). */
    private function unreadNotifications(): int
    {
        $user = Auth::user();

        return $user === null ? 0 : ($this->announcements ?? new AnnouncementService())->unreadCount($user);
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

    /**
     * Lớp đang học (năm học hiện tại), không đổi khi xem lại học kỳ cũ.
     * Không còn lớp ở năm hiện tại (đã ra trường) thì lấy lớp của kỳ đang xem.
     */
    private function className(Student $student, ?SemesterReport $current): string
    {
        $query = ClassStudent::query()->where('student_id', $student->id)->with('schoolClass:id,name');

        $enrollment = (clone $query)
            ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
            ->first();

        if ($enrollment === null && $current !== null) {
            $enrollment = $query->where('academic_year_id', $current->semester->academic_year_id)->first();
        }

        return $enrollment?->schoolClass->name ?? '';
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
     * Mọi năm học học sinh có học (mới nhất trước) và mọi học kỳ của năm đang xem.
     * Mục chưa có điểm đã công bố: available = false (năm thì semester_id = null).
     *
     * @param list<SemesterReport> $reports
     * @return array{years: list<array<string, mixed>>, terms: list<array<string, mixed>>}
     */
    private function filters(Student $student, array $reports, ?SemesterReport $current): array
    {
        if ($current === null) {
            return ['years' => [], 'terms' => []];
        }

        $currentYearId = (int) $current->semester->academic_year_id;

        // Báo cáo xếp cũ trước nên kỳ sau ghi đè kỳ trước: mỗi năm dẫn tới kỳ mới nhất có điểm.
        $latestByYear = [];
        $withScores = [];
        foreach ($reports as $report) {
            $latestByYear[(int) $report->semester->academic_year_id] = (int) $report->semester->id;
            $withScores[(int) $report->semester->id] = true;
        }

        $yearIds = ClassStudent::query()
            ->where('student_id', $student->id)
            ->pluck('academic_year_id')
            ->map(fn ($id): int => (int) $id)
            ->merge(array_keys($latestByYear))
            ->push($currentYearId)
            ->unique()
            ->values()
            ->all();

        $years = AcademicYear::query()
            ->whereIn('id', $yearIds)
            ->orderByDesc('start_date')
            ->get()
            ->map(function (AcademicYear $year) use ($latestByYear, $currentYearId, $current): array {
                $isCurrent = (int) $year->id === $currentYearId;
                $semesterId = $isCurrent ? (int) $current->semester->id : ($latestByYear[(int) $year->id] ?? null);

                return [
                    'label' => $year->name,
                    'semester_id' => $semesterId,
                    'active' => $isCurrent,
                    'available' => $semesterId !== null,
                ];
            })
            ->all();

        $terms = Semester::query()
            ->where('academic_year_id', $currentYearId)
            ->orderBy('number')
            ->get()
            ->map(fn (Semester $semester): array => [
                'label' => "Học kỳ {$semester->number}",
                'semester_id' => (int) $semester->id,
                'active' => (int) $semester->id === (int) $current->semester->id,
                'available' => isset($withScores[(int) $semester->id]),
            ])
            ->all();

        return ['years' => $years, 'terms' => $terms];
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
            return [
                'label' => $label,
                'value' => null,
                'icon' => $icon,
                'tile' => $tile,
                'dir' => null,
                'subject' => null,
                'change' => 'Chưa có dữ liệu',
                'provisional' => false,
                'note' => 'Chưa có dữ liệu',
            ];
        }

        [$dir, $text] = $this->compare($value, $previousValue);

        return [
            'label' => $label,
            'value' => $value,
            'icon' => $icon,
            'tile' => $tile,
            'dir' => $dir,
            'subject' => $subjectName,
            'change' => $text,
            'provisional' => $provisional,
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
     * @param list<GoalProgress> $goals
     * @return array{labels: list<list<string>>, values: list<float>, goal: float|null, has_provisional: bool}
     */
    private function trend(array $reports, array $goals): array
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

        // Đường mục tiêu: mục tiêu ĐTB chung của kỳ đang xem; chưa đặt thì null (biểu đồ không vẽ).
        $goal = null;
        foreach ($goals as $item) {
            if ($item->subjectId === null) {
                $goal = (float) $item->target;

                break;
            }
        }

        return ['labels' => $labels, 'values' => $values, 'goal' => $goal, 'has_provisional' => $provisional];
    }

    /** ĐTB luôn có dạng "8.3" (GradeCalculator), nên bỏ dấu chấm là ra số phần mười. */
    private static function tenths(string $average): int
    {
        return (int) str_replace('.', '', $average);
    }
}
