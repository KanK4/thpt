<?php

namespace App\Services\Scores;

use App\Enums\SubjectType;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectLevel;
use App\Models\TeachingAssignment;
use App\Services\Grading\GradeCalculator;
use InvalidArgumentException;

/**
 * Dựng bảng nhập điểm (ScoreSheet) cho một phân công dạy trong một học kỳ.
 * Quyền mở trang do TeachingAssignmentPolicy kiểm ở route; service này không kiểm quyền.
 */
final class ScoreSheetService
{
    public function build(TeachingAssignment $assignment, Semester $semester): ScoreSheet
    {
        $class = $assignment->schoolClass;
        $subject = $assignment->subject;

        if ($semester->academic_year_id !== $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $periods = SubjectLevel::query()
            ->where('subject_id', $subject->id)
            ->where('grade_level', $class->grade_level)
            ->value('periods_per_year');

        $scorable = $subject->type !== SubjectType::Commented && $periods !== null;

        $students = Student::query()
            ->whereIn(
                'id',
                ClassStudent::query()
                    ->select('student_id')
                    ->where('class_id', $class->id)
                    ->where('academic_year_id', $semester->academic_year_id)
                    // Học sinh đã nghỉ học (rời lớp) không còn trong bảng nhập điểm; điểm cũ vẫn được giữ.
                    ->whereNull('left_at'),
            )
            ->orderBy('student_code')
            ->get();

        return new ScoreSheet(
            assignment: $assignment,
            semester: $semester,
            students: $students,
            scores: $scorable ? $this->scoresByCell($assignment, $semester, $students->modelKeys()) : [],
            regularColumns: $scorable ? GradeCalculator::fromConfig()->regularCount((int) $periods) : 0,
            scorable: $scorable,
        );
    }

    /**
     * @param list<int> $studentIds
     * @return array<int, array<string, Score>>
     */
    private function scoresByCell(TeachingAssignment $assignment, Semester $semester, array $studentIds): array
    {
        $cells = [];

        $scores = Score::query()
            ->where('subject_id', $assignment->subject_id)
            ->where('semester_id', $semester->id)
            ->whereIn('student_id', $studentIds)
            ->get();

        foreach ($scores as $score) {
            $cells[$score->student_id][$score->type->value.'-'.$score->seq] = $score;
        }

        return $cells;
    }
}
