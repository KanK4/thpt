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
 * DỮ LIỆU MẪU: bài tập của 12 lớp năm học đang chạy (mỗi lớp 8 bài: 4 còn hạn, 4 đã quá hạn)
 * kèm trạng thái hoàn thành của học sinh. HS001 (student_code 001) không hoàn thành bài quá hạn nào.
 * Hạn nộp tính theo ngày chạy seeder. Chạy lại được: xóa bài tập cũ của các lớp rồi nạp lại.
 * Chạy sau AcademicSeeder và PeopleSeeder.
 */
class HomeworkSeeder extends Seeder
{
    private const SUBJECTS_PER_CLASS = 4;

    /** Mỗi môn một bài còn hạn: [số ngày nữa đến hạn, tiêu đề, mô tả]. */
    private const UPCOMING = [
        [7, 'ôn tập chương', 'Làm các bài ôn tập cuối chương trong sách giáo khoa, trình bày đầy đủ các bước.'],
        [14, 'chuẩn bị bài mới', 'Đọc trước bài tiếp theo và ghi lại ít nhất 3 câu hỏi cần trao đổi trên lớp.'],
        [21, 'bài tập nhóm', 'Làm theo nhóm 4 người, mỗi nhóm nộp một bản và ghi rõ phần việc của từng bạn.'],
        [28, 'đề cương cuối kỳ', 'Soạn đề cương ôn tập cuối học kỳ, tóm tắt kiến thức chính và các dạng bài thường gặp.'],
    ];

    /** Mỗi môn một bài đã quá hạn: [số ngày đã qua hạn, tiêu đề, mô tả]. */
    private const OVERDUE = [
        [3, 'làm lại bài kiểm tra', 'Sửa các câu làm sai trong bài kiểm tra gần nhất và giải thích vì sao sai.'],
        [7, 'phiếu luyện tập', 'Hoàn thành phiếu luyện tập đã phát trên lớp.'],
        [14, 'tóm tắt bài học', 'Tóm tắt bài học bằng sơ đồ tư duy, trình bày trong một trang giấy.'],
        [21, 'câu hỏi củng cố', 'Trả lời các câu hỏi củng cố ở cuối bài, viết ngắn gọn bằng lời của mình.'],
    ];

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

                [$daysAhead, $upcomingTitle, $upcomingDescription] = self::UPCOMING[$index];
                [$daysAgo, $overdueTitle, $overdueDescription] = self::OVERDUE[$index];

                $plans = [
                    [$upcomingTitle, $upcomingDescription, today()->addDays($daysAhead)->setTime(17, 0), false],
                    [$overdueTitle, $overdueDescription, today()->subDays($daysAgo)->setTime(17, 0), true],
                ];

                foreach ($plans as [$title, $description, $dueAt, $overdue]) {
                    $homework = Homework::create([
                        'school_id' => $class->school_id,
                        'class_id' => $class->id,
                        'subject_id' => $assignment->subject_id,
                        'teacher_id' => $assignment->teacher_id,
                        'title' => "Bài tập {$subject}: {$title}",
                        'description' => $description,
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