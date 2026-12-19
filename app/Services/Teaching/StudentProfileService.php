<?php

namespace App\Services\Teaching;

use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\Attendance;
use App\Models\ConductRating;
use App\Models\HomeroomComment;
use App\Models\PeriodAttendance;
use App\Models\Score;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectComment;
use App\Models\TeachingAssignment;
use App\Services\Homeroom\ClassAlertService;
use App\Services\Homeroom\ClassScoreMatrixService;
use App\Services\Homeroom\ConductRatingService;
use App\Services\Homeroom\HomeroomClassService;
use InvalidArgumentException;

/**
 * Hồ sơ MỘT học sinh cho giáo viên (nhóm "hồ sơ từng học sinh"). Chỉ đọc, chỉ điểm ĐÃ CÔNG BỐ, KHÔNG kiểm quyền
 * (quyền do route: GVCN là can:manageHomeroom,schoolClass; giáo viên bộ môn là can:view,assignment).
 *
 * - homeroom(): GVCN thấy điểm mọi môn, cảnh báo, chuyên cần (buổi và tiết), rèn luyện (kể cả chưa chốt), nhận xét học bạ và nhận xét môn.
 * - subject(): giáo viên bộ môn chỉ thấy PHẦN MÔN MÌNH DẠY: điểm, so với học kỳ trước, điểm danh tiết của môn đó, nhận xét môn của chính môn đó.
 *   Không có rèn luyện, nhận xét học bạ, điểm hay chuyên cần của môn khác.
 */
final class StudentProfileService
{
    private const RECENT = 10;

    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /** Học sinh đang học lớp này theo id; null nếu không thuộc lớp. */
    public function findStudent(SchoolClass $class, int $studentId): ?Student
    {
        return ($this->homeroom ?? new HomeroomClassService())->studentsOf($class)->firstWhere('id', $studentId);
    }

    /**
     * @param iterable<Semester> $semesters các học kỳ của năm học của lớp (để tính rèn luyện cả năm)
     * @return array<string, mixed>
     */
    public function homeroom(SchoolClass $class, Student $student, Semester $semester, iterable $semesters): array
    {
        $this->assertSameYear($class, $semester);

        $matrix = (new ClassScoreMatrixService())->build($class, [$semester], false);
        $row = $this->rowOf($matrix['rows'], $student);

        $subjects = [];
        foreach ($matrix['subjects'] as $id => $name) {
            $cell = $row['cells'][$id] ?? null;

            if ($cell !== null) {
                $subjects[] = [
                    'name' => $name,
                    'average' => $cell['average'],
                    'provisional' => (bool) $cell['provisional'],
                    'below' => (bool) $cell['below'],
                ];
            }
        }

        $commented = [];
        foreach ($matrix['comment_subjects'] as $id => $name) {
            $passed = $row['comments'][$id] ?? null;

            if ($passed !== null) {
                $commented[] = ['name' => $name, 'passed' => (bool) $passed];
            }
        }

        $insights = [];
        foreach ((new ClassAlertService())->forClass($class, $semester) as $alert) {
            if ((int) $alert['student']->id === (int) $student->id) {
                $insights = $alert['insights'];

                break;
            }
        }

        [$daily, $periods] = $this->marks($student, $semester, null);

        $rating = ConductRating::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->first();

        $year = (new ConductRatingService())->yearLevels($class, $semesters)[$student->id] ?? null;

        $subjectComments = [];
        foreach (SubjectComment::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->with(['subject:id,name', 'writer:id,full_name'])
            ->get()
            ->sortBy(fn (SubjectComment $comment): string => (string) $comment->subject->name) as $comment) {
            $subjectComments[] = [
                'subject' => $comment->subject->name,
                'content' => $comment->content,
                'writer' => $comment->writer?->full_name,
            ];
        }

        return [
            'overall' => $row['overall'],
            'provisional' => (bool) $row['provisional'],
            'rating' => $row['rating'],
            'subjects' => $subjects,
            'commented' => $commented,
            'insights' => $insights,
            'attendance' => [
                'days' => $this->counts($daily),
                'periods' => $this->counts($periods),
                'recent' => $this->recent($daily, $periods, true),
            ],
            'conduct' => [
                'level' => $rating?->level,
                'note' => $rating?->note,
                'published' => $rating?->isPublished() ?? false,
                'year' => $year,
            ],
            'homeroom_comment' => HomeroomComment::query()
                ->where('student_id', $student->id)
                ->where('semester_id', $semester->id)
                ->value('content'),
            'subject_comments' => $subjectComments,
        ];
    }

    /**
     * Chỉ phần của MỘT môn (phân công của giáo viên).
     *
     * @return array<string, mixed>
     */
    public function subject(TeachingAssignment $assignment, Student $student, Semester $semester): array
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $class = $assignment->schoolClass;
        $subject = $assignment->subject;
        $subjectId = (int) $subject->id;
        $commented = $subject->type === SubjectType::Commented;

        $this->assertSameYear($class, $semester);

        $service = new ClassScoreMatrixService();
        $row = $this->rowOf($service->build($class, [$semester], false)['rows'], $student);

        $cell = $commented ? null : ($row['cells'][$subjectId] ?? null);
        $passed = $commented ? ($row['comments'][$subjectId] ?? null) : null;

        // ĐTB môn ở học kỳ liền trước (cùng năm học), chỉ có nghĩa với môn tính điểm.
        $previous = null;
        $change = null;

        if ($cell !== null && (int) $semester->number > 1) {
            $before = Semester::query()
                ->where('academic_year_id', $semester->academic_year_id)
                ->where('number', (int) $semester->number - 1)
                ->first();

            if ($before !== null) {
                $beforeRow = $this->rowOf($service->build($class, [$before], false)['rows'], $student);
                $previous = $beforeRow['cells'][$subjectId]['average'] ?? null;

                if ($previous !== null) {
                    $change = self::tenths((string) $cell['average']) - self::tenths((string) $previous);
                }
            }
        }

        $scores = [];
        if (! $commented) {
            $rank = [ScoreType::Regular->value => 0, ScoreType::Midterm->value => 1, ScoreType::Final->value => 2];

            $list = Score::query()
                ->published()
                ->where('student_id', $student->id)
                ->where('subject_id', $subjectId)
                ->where('semester_id', $semester->id)
                ->get()
                ->sortBy(fn (Score $score): int => $rank[$score->type->value] * 100 + (int) $score->seq);

            foreach ($list as $score) {
                $scores[] = [
                    'label' => $score->type === ScoreType::Regular ? 'TX'.$score->seq : $score->type->value,
                    'value' => (string) $score->value,
                ];
            }
        }

        [, $periods] = $this->marks($student, $semester, $subjectId);

        return [
            'kind' => $commented ? 'comment' : 'score',
            'average' => $cell['average'] ?? null,
            'provisional' => (bool) ($cell['provisional'] ?? false),
            'below' => (bool) ($cell['below'] ?? false),
            'previous' => $previous,
            'change' => $change,
            'passed' => $passed,
            'scores' => $scores,
            'attendance' => [
                'periods' => $this->counts($periods),
                'recent' => $this->recent([], $periods, false),
            ],
            'comment' => SubjectComment::query()
                ->where('student_id', $student->id)
                ->where('subject_id', $subjectId)
                ->where('semester_id', $semester->id)
                ->value('content'),
        ];
    }

    /**
     * Dòng của học sinh trong ma trận điểm; không có thì dòng rỗng.
     *
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>
     */
    private function rowOf(array $rows, Student $student): array
    {
        foreach ($rows as $row) {
            if ((int) $row['student']->id === (int) $student->id) {
                return $row;
            }
        }

        return ['cells' => [], 'comments' => [], 'overall' => null, 'provisional' => false, 'rating' => null];
    }

    /**
     * Điểm danh trong học kỳ, mới nhất trước.
     *
     * @return array{0: \Illuminate\Support\Collection<int, Attendance>, 1: \Illuminate\Support\Collection<int, PeriodAttendance>}
     */
    private function marks(Student $student, Semester $semester, ?int $subjectId): array
    {
        $from = $semester->start_date->toDateString();
        $to = $semester->end_date->toDateString();

        $daily = $subjectId !== null ? collect() : Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->orderByDesc('attendance_date')
            ->get();

        $query = PeriodAttendance::query()
            ->where('student_id', $student->id)
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->with(['period:id,number', 'subject:id,name'])
            ->orderByDesc('attendance_date');

        if ($subjectId !== null) {
            $query->where('subject_id', $subjectId);
        }

        return [$daily, $query->get()];
    }

    /**
     * @param iterable<Attendance|PeriodAttendance> $marks
     * @return array{excused: int, unexcused: int, late: int}
     */
    private function counts(iterable $marks): array
    {
        $counts = ['excused' => 0, 'unexcused' => 0, 'late' => 0];

        foreach ($marks as $mark) {
            $counts[$mark->status->value]++;
        }

        return $counts;
    }

    /**
     * @param iterable<Attendance> $daily
     * @param iterable<PeriodAttendance> $periods
     * @param bool $withSubject true thì ghi cả tên môn ở cột "Tiết" (GVCN); false thì chỉ số tiết (giáo viên bộ môn)
     * @return list<array{date: string, where: string, label: string, note: ?string}>
     */
    private function recent(iterable $daily, iterable $periods, bool $withSubject): array
    {
        $items = [];

        foreach ($daily as $mark) {
            $items[] = [
                'sort' => $mark->attendance_date->toDateString().'-0',
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Cả ngày',
                'label' => $mark->status->label(),
                'note' => $mark->note,
            ];
        }

        foreach ($periods as $mark) {
            $items[] = [
                'sort' => $mark->attendance_date->toDateString().'-1-'.str_pad((string) $mark->period->number, 2, '0', STR_PAD_LEFT),
                'date' => $mark->attendance_date->format('d/m/Y'),
                'where' => 'Tiết '.$mark->period->number.($withSubject ? ' · '.$mark->subject->name : ''),
                'label' => $mark->status->label(),
                'note' => $mark->note,
            ];
        }

        usort($items, fn (array $a, array $b): int => strcmp($b['sort'], $a['sort']));

        return array_map(
            fn (array $item): array => ['date' => $item['date'], 'where' => $item['where'], 'label' => $item['label'], 'note' => $item['note']],
            array_slice($items, 0, self::RECENT),
        );
    }

    private function assertSameYear(SchoolClass $class, Semester $semester): void
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }
    }

    private static function tenths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }
}
