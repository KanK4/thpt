<?php

namespace App\Services\Dashboard;

use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Services\Grading\GradeCalculator;

/**
 * Dựng bảng điểm một học kỳ của học sinh, chỉ từ điểm ĐÃ CÔNG BỐ. ĐTB lấy từ StudentReportService
 * (mọi phép tính điểm đi qua GradeCalculator), service này chỉ xếp các ô điểm gốc.
 * Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class StudentScoreTableService
{
    public function __construct(
        private readonly ?StudentReportService $reports = null,
    ) {}

    public function build(Student $student, Semester $semester): StudentScoreTable
    {
        $gradeLevel = ClassStudent::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->with('schoolClass:id,grade_level')
            ->first()
            ?->schoolClass->grade_level;

        if ($gradeLevel === null) {
            return new StudentScoreTable($semester, null, [], [], null, false);
        }

        $subjects = Subject::query()
            ->where('school_id', $student->school_id)
            ->whereHas('levels', fn ($query) => $query->where('grade_level', $gradeLevel))
            ->with(['levels' => fn ($query) => $query->where('grade_level', $gradeLevel)])
            ->orderBy('name')
            ->get();

        $scoredSubjects = $subjects->filter(fn (Subject $s): bool => $s->type === SubjectType::Scored);
        $commentedSubjects = $subjects->filter(fn (Subject $s): bool => $s->type === SubjectType::Commented);

        $scores = Score::query()
            ->published()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->whereIn('subject_id', $scoredSubjects->modelKeys())
            ->get()
            ->groupBy('subject_id');

        $comments = CommentResult::query()
            ->published()
            ->where('student_id', $student->id)
            ->where('semester_id', $semester->id)
            ->whereIn('subject_id', $commentedSubjects->modelKeys())
            ->get()
            ->keyBy('subject_id');

        $report = $this->reportOf($student, $semester);
        $averages = [];

        foreach ($report?->subjects ?? [] as $average) {
            $averages[$average->subjectId] = $average;
        }

        $calculator = GradeCalculator::fromConfig();
        $scored = [];

        foreach ($scoredSubjects as $subject) {
            $subjectScores = $scores->get($subject->id, collect());

            $regular = $subjectScores
                ->filter(fn (Score $score): bool => $score->type === ScoreType::Regular)
                ->mapWithKeys(fn (Score $score): array => [$score->seq => $score->value]);

            $expected = $calculator->regularCount((int) $subject->levels->first()->periods_per_year);
            $columns = max($expected, (int) ($regular->keys()->max() ?? 0));

            $cells = [];
            for ($seq = 1; $seq <= $columns; $seq++) {
                $cells[] = $regular->get($seq);
            }

            $average = $averages[$subject->id] ?? null;

            $scored[] = new ScoreTableRow(
                $subject->id,
                $subject->name,
                $cells,
                $subjectScores->first(fn (Score $s): bool => $s->type === ScoreType::Midterm)?->value,
                $subjectScores->first(fn (Score $s): bool => $s->type === ScoreType::Final)?->value,
                $average?->average,
                $average?->provisional ?? false,
            );
        }

        $commented = [];

        foreach ($commentedSubjects as $subject) {
            $commented[] = new CommentTableRow($subject->id, $subject->name, $comments->get($subject->id)?->result);
        }

        return new StudentScoreTable(
            $semester,
            (int) $gradeLevel,
            $scored,
            $commented,
            $report?->overall,
            $report?->provisional ?? false,
        );
    }

    private function reportOf(Student $student, Semester $semester): ?SemesterReport
    {
        foreach (($this->reports ?? new StudentReportService())->reports($student) as $report) {
            if ($report->semester->id === $semester->id) {
                return $report;
            }
        }

        return null;
    }
}