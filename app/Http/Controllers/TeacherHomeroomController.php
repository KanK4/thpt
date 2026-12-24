<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Ai\AiSettings;
use App\Services\Attendance\PeriodAttendanceService;
use App\Services\Homeroom\AttendanceService;
use App\Services\Homeroom\ClassAlertService;
use App\Services\Homeroom\ClassHonorService;
use App\Services\Homeroom\ClassReportService;
use App\Services\Homeroom\ClassScoreMatrixService;
use App\Services\Homeroom\HomeroomClassService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard "Lớp chủ nhiệm" của giáo viên. Vai trò do route (EnsureRole), quyền trên từng lớp
 * do SchoolClassPolicy::manageHomeroom (can:manageHomeroom,schoolClass). Học kỳ chỉ nhận trong danh sách của SemesterResolver.
 */
final class TeacherHomeroomController extends Controller
{
    public function __construct(
        private readonly HomeroomClassService $homeroom,
        private readonly SemesterResolver $semesters,
        private readonly ClassReportService $reports,
        private readonly ClassAlertService $alerts,
        private readonly ClassScoreMatrixService $matrix,
        private readonly ClassHonorService $honors,
        private readonly AttendanceService $attendance,
        private readonly PeriodAttendanceService $periodAttendance,
    ) {}

    /** Chuyển tới lớp chủ nhiệm đầu tiên; không chủ nhiệm lớp nào thì 403. */
    public function index(Request $request): RedirectResponse
    {
        $class = $this->homeroom->classesFor($request->user())->first();

        abort_if($class === null, 403);

        return redirect()->route('teacher.homeroom.show', $class);
    }

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $report = $this->reports->build($schoolClass, $semester);

        // So sánh ĐTB lớp giữa các học kỳ của năm học (học kỳ đang xem dùng lại kết quả vừa tính).
        $comparison = $semesters
            ->map(fn ($item): array => [
                'semester' => $item,
                'average' => $item->id === $semester->id
                    ? $report['summary']['class_average']
                    : $this->reports->build($schoolClass, $item)['summary']['class_average'],
            ])
            ->all();

        return view('teacher.homeroom.show', [
            'class' => $schoolClass,
            'classes' => $this->homeroom->classesFor($request->user()),
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $report['rows'],
            'summary' => $report['summary'],
            'alerts' => $this->alerts->forClass($schoolClass, $semester),
            // Ma trận điểm cả lớp (học sinh x môn) cho học kỳ đang xem, hiện ngay ở tổng quan.
            'matrix' => $this->matrix->build($schoolClass, [$semester], false),
            'comparison' => $comparison,
            'aiEnabled' => app(AiSettings::class)->isEnabled($schoolClass->school_id),
            'attendance' => $this->attendance->summary($schoolClass, today()),
            'absences' => $this->frequentAbsences($schoolClass, $semester),
            'absenceMinDays' => $this->minDays(),
            'absenceMinPeriods' => $this->minPeriods(),
        ]);
    }

    /** Bảng điểm cả lớp theo học kỳ hoặc cả năm (?period=year), lọc một môn bằng ?subject=. */
    public function scores(Request $request, SchoolClass $schoolClass): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $isYear = $request->query('period') === 'year';
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $matrix = $this->matrix->build($schoolClass, $isYear ? $semesters->all() : [$semester], $isYear);

        // Môn không có trong lớp thì coi như không lọc.
        $subjectId = $request->integer('subject');
        if (! isset($matrix['subjects'][$subjectId]) && ! isset($matrix['comment_subjects'][$subjectId])) {
            $subjectId = 0;
        }

        $lists = $this->honors->build($matrix['rows'], $matrix['subjects'], $matrix['comment_subjects']);

        return view('teacher.homeroom.scores', [
            'class' => $schoolClass,
            'semesters' => $semesters,
            'semester' => $semester,
            'isYear' => $isYear,
            'subjectId' => $subjectId,
            'subjects' => $matrix['subjects'],
            'commentSubjects' => $matrix['comment_subjects'],
            'rows' => $matrix['rows'],
            'honors' => $lists['honors'],
            'retake' => $lists['retake'],
            'honorRating' => $lists['honor_rating'],
        ]);
    }

    /**
     * Học sinh nghỉ nhiều trong học kỳ: số BUỔI vắng (điểm danh ngày của GVCN) hoặc số TIẾT vắng (điểm danh của giáo viên bộ môn,
     * mọi môn) chạm ngưỡng trong config('attendance'). Chỉ tính vắng có phép và không phép; đi muộn chỉ hiện kèm.
     *
     * @return list<array{student: \App\Models\Student, day_absent: int, day_excused: int, day_unexcused: int, period_absent: int, period_excused: int, period_unexcused: int, late: int}>
     */
    private function frequentAbsences(SchoolClass $class, Semester $semester): array
    {
        $days = $this->attendance->absenceCounts($class, $semester);
        $periods = $this->periodAttendance->absenceCounts($class, $semester);
        $zero = ['excused' => 0, 'unexcused' => 0, 'late' => 0];
        $rows = [];

        foreach ($this->homeroom->studentsOf($class) as $student) {
            $d = $days[$student->id] ?? $zero;
            $p = $periods[$student->id] ?? $zero;
            $dayAbsent = $d['excused'] + $d['unexcused'];
            $periodAbsent = $p['excused'] + $p['unexcused'];

            if ($dayAbsent < $this->minDays() && $periodAbsent < $this->minPeriods()) {
                continue;
            }

            $rows[] = [
                'student' => $student,
                'day_absent' => $dayAbsent,
                'day_excused' => $d['excused'],
                'day_unexcused' => $d['unexcused'],
                'period_absent' => $periodAbsent,
                'period_excused' => $p['excused'],
                'period_unexcused' => $p['unexcused'],
                'late' => $d['late'] + $p['late'],
            ];
        }

        usort(
            $rows,
            fn (array $a, array $b): int => [-$a['period_absent'], -$a['day_absent'], $a['student']->student_code]
                <=> [-$b['period_absent'], -$b['day_absent'], $b['student']->student_code],
        );

        return $rows;
    }

    private function minDays(): int
    {
        return max(1, (int) config('attendance.frequent_absence_days', 5));
    }

    private function minPeriods(): int
    {
        return max(1, (int) config('attendance.frequent_absence_periods', 10));
    }

    /** Chỉ học kỳ thuộc năm học của lớp (ClassReportService từ chối học kỳ năm khác). */
    private function semestersOf(Request $request, SchoolClass $class)
    {
        return $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
    }
}
