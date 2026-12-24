<?php

namespace App\Services\Dashboard;

use App\Enums\CommentOutcome;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\ConductRating;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Services\Homeroom\AcademicClassifier;
use App\Services\Homeroom\StudentConductService;
use App\Services\Homeroom\StudentHomeroomCommentService;

/**
 * Dữ liệu trang "Kết quả và nhận xét" của học sinh / phụ huynh, theo từng học kỳ.
 * CHỈ công khai khi GVCN đã chốt đánh giá rèn luyện của học kỳ đó (ConductRating.published_at):
 * chưa chốt thì 'result' = null, kể cả khi giáo viên bộ môn đã viết nhận xét.
 * ĐTB lấy từ StudentReportService (chỉ điểm đã công bố), xếp loại qua AcademicClassifier.
 * Chỉ đọc, KHÔNG kiểm quyền (quyền do route can:view,student).
 */
final class StudentResultService
{
    public function __construct(
        private readonly StudentReportService $reports,
        private readonly StudentConductService $conduct,
        private readonly StudentHomeroomCommentService $homeroomComment,
    ) {}

    /**
     * @param int|null $requestedSemesterId không thuộc năm học em có học thì bỏ qua
     * @return array{
     *   semester: array{id: int, number: int, label: string}|null,
     *   years: list<array<string, mixed>>,
     *   terms: list<array<string, mixed>>,
     *   result: array<string, mixed>|null
     * }
     */
    public function build(Student $student, ?int $requestedSemesterId = null): array
    {
        // Mọi học kỳ thuộc các năm học em có xếp lớp, cũ trước.
        $semesters = Semester::query()
            ->whereIn('academic_year_id', ClassStudent::query()
                ->where('student_id', $student->id)
                ->select('academic_year_id'))
            ->with('academicYear')
            ->get()
            ->sortBy(fn (Semester $s): string => $s->academicYear->start_date->toDateString().'-'.$s->number)
            ->values();

        if ($semesters->isEmpty()) {
            return ['semester' => null, 'years' => [], 'terms' => [], 'result' => null];
        }

        $published = ConductRating::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->pluck('semester_id')
            ->map(fn ($id): int => (int) $id)
            ->flip();

        // Mặc định: kỳ mới nhất đã công bố; chưa có thì kỳ 1 của năm hiện tại.
        $pick = fn ($list) => $list->last(fn (Semester $s): bool => $published->has($s->id)) ?? $list->first();

        $current = $semesters->firstWhere('id', $requestedSemesterId);
        if ($current === null) {
            $thisYear = $semesters->filter(fn (Semester $s): bool => (bool) $s->academicYear->is_current);
            $current = $semesters->last(fn (Semester $s): bool => $published->has($s->id))
                ?? ($thisYear->isEmpty() ? $semesters->last() : $thisYear->first());
        }

        $yearId = (int) $current->academic_year_id;

        $years = $semesters->groupBy('academic_year_id')
            ->map(function ($list) use ($pick, $yearId, $current): array {
                $isCurrent = (int) $list->first()->academic_year_id === $yearId;

                return [
                    'label' => $list->first()->academicYear->name,
                    'semester_id' => (int) ($isCurrent ? $current : $pick($list))->id,
                    'active' => $isCurrent,
                ];
            })
            ->values()
            ->reverse()
            ->values()
            ->all();

        $terms = $semesters->where('academic_year_id', $yearId)
            ->map(fn (Semester $s): array => [
                'label' => "Học kỳ {$s->number}",
                'semester_id' => (int) $s->id,
                'active' => (int) $s->id === (int) $current->id,
            ])
            ->values()
            ->all();

        return [
            'semester' => [
                'id' => (int) $current->id,
                'number' => (int) $current->number,
                'label' => "Học kỳ {$current->number} · {$current->academicYear->name}",
            ],
            'years' => $years,
            'terms' => $terms,
            'result' => $published->has($current->id) ? $this->result($student, $current) : null,
        ];
    }

    /** @return array<string, mixed> chỉ gọi cho học kỳ đã công bố */
    private function result(Student $student, Semester $semester): array
    {
        $report = null;
        foreach ($this->reports->reports($student) as $item) {
            if ((int) $item->semester->id === (int) $semester->id) {
                $report = $item;

                break;
            }
        }

        $averages = [];
        foreach ($report?->subjects ?? [] as $subject) {
            $averages[$subject->subjectId] = $subject;
        }

        $outcomes = CommentResult::query()
            ->published()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->get()
            ->keyBy('subject_id');

        $comments = SubjectComment::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->with('writer:id,full_name')
            ->get()
            ->keyBy('subject_id');

        $subjectIds = array_unique([...array_keys($averages), ...$outcomes->keys()->all(), ...$comments->keys()->all()]);

        $subjects = Subject::query()
            ->whereIn('id', $subjectIds)
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (Subject $subject): array => [
                'id' => (int) $subject->id,
                'name' => $subject->name,
                'average' => ($averages[$subject->id] ?? null)?->average,
                'provisional' => ($averages[$subject->id] ?? null)?->provisional ?? false,
                'outcome' => $outcomes->get($subject->id)?->result->label(),
                'failed' => $outcomes->get($subject->id)?->result === CommentOutcome::Fail,
                'comment' => $comments->get($subject->id)?->content,
                'writer' => $comments->get($subject->id)?->writer?->full_name,
            ])
            ->all();

        $failed = $outcomes->filter(fn (CommentResult $r): bool => $r->result === CommentOutcome::Fail)->count();
        $list = array_values(array_map(fn (SubjectAverage $s): string => $s->average, $averages));
        $conduct = $this->conduct->forStudent($student, $semester->id);

        return [
            'overall' => $report?->overall,
            'provisional' => $report?->provisional ?? false,
            'academic' => $list === [] ? null : AcademicClassifier::fromConfig()->classify($list, $failed)?->label(),
            'conduct' => $conduct['rating'],
            'conduct_year' => (int) $semester->number === 2 ? $conduct['year'] : null,
            'homeroom_comment' => $this->homeroomComment->forStudent($student, $semester->id)['content'] ?? null,
            'subjects' => $subjects,
        ];
    }
}
