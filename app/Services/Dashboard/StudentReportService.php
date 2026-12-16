<?php

namespace App\Services\Dashboard;

use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectLevel;
use App\Services\Grading\GradeCalculator;
use Illuminate\Support\Collection;

/**
 * Tính ĐTB từng môn và ĐTB chung theo từng học kỳ, chỉ từ điểm ĐÃ CÔNG BỐ.
 * Mọi phép tính điểm đi qua GradeCalculator. Không kiểm quyền: người gọi tự kiểm.
 */
final class StudentReportService
{
    /**
     * @return list<SemesterReport> theo thời gian, cũ trước; chỉ gồm học kỳ có điểm đã công bố
     */
    public function reports(Student $student): array
    {
        return $this->reportsForMany([$student])[$student->id];
    }

    /**
     * Như reports() nhưng cho nhiều học sinh, số câu truy vấn không tăng theo sĩ số.
     *
     * @param iterable<Student> $students
     * @return array<int, list<SemesterReport>> theo id học sinh; em chưa có điểm thì mảng rỗng
     */
    public function reportsForMany(iterable $students): array
    {
        $result = [];

        foreach ($students as $student) {
            $result[$student->id] = [];
        }

        if ($result === []) {
            return [];
        }

        $scores = Score::query()
            ->published()
            ->whereIn('student_id', array_keys($result))
            ->whereHas('subject', fn ($query) => $query->where('type', SubjectType::Scored->value))
            ->with(['subject:id,name', 'semester.academicYear'])
            ->get();

        if ($scores->isEmpty()) {
            return $result;
        }

        // Khối lớp của từng học sinh theo từng năm học.
        $classRows = ClassStudent::query()
            ->whereIn('student_id', array_keys($result))
            ->whereIn('academic_year_id', $scores->pluck('semester.academic_year_id')->unique()->values()->all())
            ->with('schoolClass:id,grade_level')
            ->get();

        // Số tiết cả năm theo "môn-khối", để biết mỗi học kỳ cần bao nhiêu cột TX.
        $levels = SubjectLevel::query()
            ->whereIn('subject_id', $scores->pluck('subject_id')->unique()->values()->all())
            ->whereIn('grade_level', $classRows->pluck('schoolClass.grade_level')->unique()->values()->all())
            ->get()
            ->mapWithKeys(fn (SubjectLevel $level): array => [$level->subject_id.'-'.$level->grade_level => $level->periods_per_year]);

        $rowsByStudent = $classRows->groupBy('student_id');
        $calculator = GradeCalculator::fromConfig();

        foreach ($scores->groupBy('student_id') as $studentId => $studentScores) {
            $semesters = $studentScores->pluck('semester')
                ->unique('id')
                ->sortBy(fn (Semester $semester): string => sprintf(
                    '%s-%02d',
                    $semester->academicYear->start_date->toDateString(),
                    $semester->number,
                ))
                ->values();

            $gradeByYear = $rowsByStudent->get($studentId, collect())
                ->mapWithKeys(fn (ClassStudent $row): array => [$row->academic_year_id => $row->schoolClass->grade_level]);

            $scoresBySemester = $studentScores->groupBy('semester_id');

            $result[$studentId] = $semesters
                ->map(fn (Semester $semester): SemesterReport => $this->report(
                    $semester,
                    $gradeByYear[$semester->academic_year_id] ?? null,
                    $scoresBySemester[$semester->id],
                    $levels,
                    $calculator,
                ))
                ->all();
        }

        return $result;
    }

    /**
     * @param Collection<int, Score> $scores điểm đã công bố của một học sinh trong học kỳ này
     * @param Collection<string, int> $levels số tiết theo "môn-khối"
     */
    private function report(
        Semester $semester,
        ?int $gradeLevel,
        Collection $scores,
        Collection $levels,
        GradeCalculator $calculator,
    ): SemesterReport {
        $subjects = [];

        foreach ($scores->groupBy('subject_id')->sortKeys() as $subjectId => $subjectScores) {
            $regular = $subjectScores
                ->filter(fn (Score $score): bool => $score->type === ScoreType::Regular)
                ->sortBy('seq')
                ->map(fn (Score $score): string => $score->value)
                ->values()
                ->all();
            $midterm = $subjectScores->first(fn (Score $score): bool => $score->type === ScoreType::Midterm)?->value;
            $final = $subjectScores->first(fn (Score $score): bool => $score->type === ScoreType::Final)?->value;

            $periods = $gradeLevel === null ? null : $levels->get($subjectId.'-'.$gradeLevel);
            $expected = $periods === null ? null : $calculator->regularCount((int) $periods);

            // Không biết số cột cần có thì không thể gọi là "đủ điểm": coi như tạm tính.
            $official = $expected === null
                ? null
                : $calculator->semesterAverage($regular, $midterm, $final, $expected);
            $average = $official ?? $calculator->provisionalAverage($regular, $midterm, $final);

            if ($average === null) {
                continue;
            }

            $subjects[] = new SubjectAverage(
                (int) $subjectId,
                $subjectScores->first()->subject->name,
                $average,
                $official === null,
            );
        }

        return new SemesterReport(
            $semester,
            $gradeLevel,
            $subjects,
            $calculator->overallAverage(array_map(fn (SubjectAverage $s): string => $s->average, $subjects)),
            in_array(true, array_map(fn (SubjectAverage $s): bool => $s->provisional, $subjects), true),
        );
    }
}
