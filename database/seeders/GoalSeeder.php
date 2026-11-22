<?php

namespace Database\Seeders;

use App\Enums\ScoreSource;
use App\Models\AcademicYear;
use App\Models\Combination;
use App\Models\Goal;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: mục tiêu ĐTB chung của học kỳ đang chạy và tổ hợp xét tuyển cho vài học sinh đầu danh sách.
 * HS001 có thêm mục tiêu môn Toán và hai tổ hợp (một nguồn "Cả năm" để thử trạng thái chưa đủ điểm).
 * Chạy lại được nhiều lần (updateOrCreate). Chạy sau AcademicSeeder và PeopleSeeder.
 */
class GoalSeeder extends Seeder
{
    private const STUDENT_COUNT = 5;

    /** Mục tiêu ĐTB chung theo thứ tự học sinh (xoay vòng). */
    private const OVERALL_TARGETS = ['8.00', '7.50', '8.00', '7.00', '8.50'];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $semester = $this->currentSemester($year);
        $combinations = Combination::orderBy('code')->get()->keyBy('code');
        $math = Subject::where('school_id', $year->school_id)->where('code', 'TOAN')->first();

        $students = Student::orderBy('student_code')->limit(self::STUDENT_COUNT)->get();

        foreach ($students as $index => $student) {
            $this->goal($student, $year, $semester, null, self::OVERALL_TARGETS[$index % count(self::OVERALL_TARGETS)]);

            if ($index === 0 && $math !== null) {
                $this->goal($student, $year, $semester, $math, '8.50');
            }

            foreach ($this->choicesFor($index) as [$code, $source]) {
                $combination = $combinations->get($code);

                if ($combination === null) {
                    continue;
                }

                StudentCombination::updateOrCreate(
                    ['student_id' => $student->id, 'combination_id' => $combination->id],
                    ['score_source' => $source, 'academic_year_id' => null],
                );
            }
        }
    }

    /** Học kỳ đang diễn ra theo ngày; ngoài mọi học kỳ thì lấy học kỳ đầu của năm đang chạy. */
    private function currentSemester(AcademicYear $year): Semester
    {
        $semesters = Semester::where('academic_year_id', $year->id)->orderBy('number')->get();
        $today = today();

        return $semesters->first(fn (Semester $s): bool => $s->start_date->lte($today) && $s->end_date->gte($today))
            ?? $semesters->firstOrFail();
    }

    private function goal(Student $student, AcademicYear $year, Semester $semester, ?Subject $subject, string $target): void
    {
        Goal::updateOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'semester_id' => $semester->id,
                'subject_id' => $subject?->id,
            ],
            ['school_id' => $student->school_id, 'target_value' => $target],
        );
    }

    /** @return list<array{0: string, 1: ScoreSource}> */
    private function choicesFor(int $index): array
    {
        if ($index === 0) {
            return [['A00', ScoreSource::Semester1], ['D01', ScoreSource::Year]];
        }

        $codes = ['A00', 'A01', 'B00', 'C00', 'D01'];
        $choices = [[$codes[$index % 5], ScoreSource::Semester1]];

        if ($index % 2 === 0) {
            $choices[] = [$codes[($index + 1) % 5], ScoreSource::Semester1];
        }

        return $choices;
    }
}