<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: bài tập của 12 lớp năm học đang chạy (mỗi lớp 9 bài: sắp đến hạn và đã quá hạn)
 * kèm trạng thái hoàn thành của học sinh. HS001 (student_code 001) không hoàn thành bài quá hạn nào.
 * Hạn nộp tính theo ngày chạy seeder. Chạy lại được: xóa bài tập cũ của các lớp rồi nạp lại.
 * Chạy sau AcademicSeeder và PeopleSeeder.
 */
class HomeworkSeeder extends Seeder
{
    private const SUBJECTS_PER_CLASS = 4;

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
        $classes = SchoolClass::where('academic_year_id', $year->id)->orderBy('id')->get();

        Homework::whereIn('class_id', $classes->modelKeys())->delete();

        $firstStudentId = Student::orderBy('student_code')->value('id');
        $now = now();
        $statuses = [];

        foreach ($classes as $class) {
            $studentIds = ClassStudent::where('class_id', $class->id)
                ->where('academic_year_id', $year->id)
                ->pluck('student_id');

            $assignments = TeachingAssignment::with('subject:id,name')
                ->where('class_id', $class->id)
                ->orderBy('subject_id')
                ->limit(self::SUBJECTS_PER_CLASS)
                ->get();

            foreach ($assignments->values() as $index => $assignment) {
                $subject = $assignment->subject->name;

                $plans = [
                    ["Bài tập {$subject}: ôn tập chương", today()->addDays(2 + $index)->setTime(17, 0), false],
                    ["Bài tập {$subject}: làm lại bài kiểm tra", today()->subDays(1 + $index)->setTime(17, 0), true],
                ];

                if ($index === 0) {
                    $plans[] = ["Bài tập {$subject}: chuẩn bị bài mới", today()->addDays(7)->setTime(17, 0), false];
                }

                foreach ($plans as [$title, $dueAt, $overdue]) {
                    $homework = Homework::create([
                        'school_id' => $class->school_id,
                        'class_id' => $class->id,
                        'subject_id' => $assignment->subject_id,
                        'teacher_id' => $assignment->teacher_id,
                        'title' => $title,
                        'description' => 'Hoàn thành các bài tập giáo viên đã giao trên lớp.',
                        'due_at' => $dueAt,
                    ]);

                    foreach ($studentIds as $studentId) {
                        if ($overdue && $studentId === $firstStudentId) {
                            continue;
                        }

                        if (($studentId + $homework->id) % 3 === 0) {
                            $statuses[] = [
                                'homework_id' => $homework->id,
                                'student_id' => $studentId,
                                'completed_at' => $now->copy()->subDay()->toDateTimeString(),
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }
        }

        foreach (array_chunk($statuses, 500) as $chunk) {
            DB::table('homework_statuses')->insert($chunk);
        }
    }
}