<?php

namespace App\Services\Teaching;

use App\Enums\ScoreStatus;
use App\Enums\SubjectType;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\SubjectStatsService;
use Carbon\CarbonInterface;

/**
 * Tóm tắt trang đầu của giáo viên: tiết dạy hôm nay (lấy từ TeacherScheduleService, không tính lại),
 * số ô điểm nháp chưa công bố và số học sinh dưới 5,0 theo từng phân công (lớp + môn) của năm học hiện tại,
 * trong học kỳ mà trang Nhập điểm chọn mặc định (SemesterResolver::pick). Điểm dưới 5,0 chỉ tính từ điểm ĐÃ CÔNG BỐ
 * (SubjectStatsService). Chỉ đọc, không kiểm quyền: chỉ truyền giáo viên của chính người đăng nhập.
 */
final class TeacherOverviewService
{
    public function __construct(
        private readonly ?TeacherScheduleService $schedule = null,
        private readonly ?SemesterResolver $semesters = null,
        private readonly ?SubjectStatsService $stats = null,
    ) {}

    /**
     * @return array{
     *     semester: ?Semester,
     *     lessons: list<array{number: int, start: ?string, end: ?string, class: string, subject: string, status: string, assignment_id: ?int, cover_id: ?int, recorded: bool, room: ?string, room_changed: bool}>,
     *     rows: list<array{assignment: TeachingAssignment, class: string, subject: string, commented: bool, draft_count: int, below_count: ?int}>,
     *     draft_total: int,
     *     below_classes: int
     * }
     */
    public function build(Teacher $teacher, CarbonInterface $today): array
    {
        $resolver = $this->semesters ?? new SemesterResolver();
        $semesters = $resolver->forSchool((int) $teacher->school_id);
        $semester = $resolver->pick($semesters, null, $today);

        $assignments = $teacher->teachingAssignments()
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject'])
            ->get()
            ->sortBy(fn (TeachingAssignment $item): string => $item->schoolClass->name.'|'.$item->subject->name)
            ->values();

        $rows = [];

        foreach ($assignments as $assignment) {
            $class = $assignment->schoolClass;
            $commented = $assignment->subject->type === SubjectType::Commented;
            $drafts = 0;
            $below = null;

            if ($semester !== null && (int) $semester->academic_year_id === (int) $class->academic_year_id && ! $commented) {
                $drafts = $this->draftCount($assignment, $semester);

                $classSemesters = $semesters
                    ->where('academic_year_id', $class->academic_year_id)
                    ->sortBy('number')
                    ->values();

                $stats = ($this->stats ?? new SubjectStatsService())->build($assignment, $semester, $classSemesters);
                $below = $stats['kind'] === 'score' ? (int) $stats['below_count'] : null;
            }

            $rows[] = [
                'assignment' => $assignment,
                'class' => (string) $class->name,
                'subject' => (string) $assignment->subject->name,
                'commented' => $commented,
                'draft_count' => $drafts,
                'below_count' => $below,
            ];
        }

        return [
            'semester' => $semester,
            'lessons' => $this->lessonsToday($teacher, $today),
            'rows' => $rows,
            'draft_total' => array_sum(array_column($rows, 'draft_count')),
            'below_classes' => count(array_filter($rows, fn (array $row): bool => ($row['below_count'] ?? 0) > 0)),
        ];
    }

    /** Các tiết hôm nay của giáo viên theo số tiết, kèm giờ học. Chủ nhật hoặc ngoài học kỳ thì rỗng. */
    private function lessonsToday(Teacher $teacher, CarbonInterface $today): array
    {
        $week = ($this->schedule ?? new TeacherScheduleService())->week($teacher, $today);
        $byPeriod = $week['cells'][$today->dayOfWeekIso - 1] ?? [];
        $periods = $week['periods']->keyBy('number');

        ksort($byPeriod);

        $lessons = [];

        foreach ($byPeriod as $number => $items) {
            $period = $periods->get($number);

            foreach ($items as $item) {
                $lessons[] = [
                    'number' => (int) $number,
                    'start' => $period === null ? null : substr((string) $period->start_time, 0, 5),
                    'end' => $period === null ? null : substr((string) $period->end_time, 0, 5),
                    'class' => $item['class'],
                    'subject' => $item['subject'],
                    'room' => $item['room'],
                    'room_changed' => $item['room_changed'],
                    'status' => $item['status'],
                    'assignment_id' => $item['assignment_id'],
                    'cover_id' => $item['cover_id'],
                    'recorded' => $item['recorded'],
                ];
            }
        }

        return $lessons;
    }

    /** Số điểm nháp của phân công trong học kỳ (chỉ học sinh của lớp), cùng cách đếm với trang Nhập điểm. */
    private function draftCount(TeachingAssignment $assignment, Semester $semester): int
    {
        return Score::query()
            ->where('subject_id', $assignment->subject_id)
            ->where('semester_id', $semester->id)
            ->where('status', ScoreStatus::Draft->value)
            ->whereIn('student_id', ClassStudent::query()
                ->where('class_id', $assignment->class_id)
                ->where('academic_year_id', $semester->academic_year_id)
                ->whereNull('left_at')
                ->select('student_id'))
            ->count();
    }
}
