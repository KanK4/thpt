<?php

namespace Database\Seeders;

use App\Enums\HomeworkKind;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: báo lịch của 12 lớp năm học đang chạy (mỗi lớp 8 mục: 4 sắp tới, 4 đã qua).
 * Mỗi mục có loại (bài tập về nhà, kiểm tra, khác) và có thể có tiết; hạn là 00:00 của ngày.
 * Ngày tính theo ngày chạy seeder. Chạy lại được: xóa báo lịch cũ của các lớp rồi nạp lại.
 * Chạy sau AcademicSeeder, PeopleSeeder và bảng tiết (periods).
 */
class HomeworkSeeder extends Seeder
{
    private const SUBJECTS_PER_CLASS = 4;

    /** Mỗi môn một mục sắp tới: [số ngày nữa, loại, nội dung, ghi chú]. */
    private const UPCOMING = [
        [3, HomeworkKind::Test, 'kiểm tra 15 phút', 'Ôn các bài đã học trong tuần, mang giấy kiểm tra.'],
        [7, HomeworkKind::Homework, 'ôn tập chương', 'Làm các bài ôn tập cuối chương trong sách giáo khoa.'],
        [14, HomeworkKind::Other, 'chuẩn bị bài mới', 'Đọc trước bài tiếp theo và ghi lại 3 câu hỏi cần trao đổi.'],
        [21, HomeworkKind::Homework, 'bài tập nhóm', 'Làm theo nhóm 4 người, mỗi nhóm nộp một bản.'],
    ];

    /** Mỗi môn một mục đã qua: [số ngày đã qua, loại, nội dung, ghi chú]. */
    private const PAST = [
        [2, HomeworkKind::Homework, 'làm lại bài kiểm tra', 'Sửa các câu làm sai và giải thích vì sao sai.'],
        [6, HomeworkKind::Test, 'kiểm tra 45 phút', 'Kiểm tra giữa kỳ, phạm vi các chương đã học.'],
        [13, HomeworkKind::Other, 'nộp phiếu luyện tập', 'Nộp phiếu luyện tập đã phát trên lớp.'],
        [20, HomeworkKind::Homework, 'tóm tắt bài học', 'Tóm tắt bài học bằng sơ đồ tư duy trong một trang giấy.'],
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

        // Số tiết -> id tiết, theo từng trường.
        $periodIds = Period::query()->get(['id', 'school_id', 'number'])
            ->groupBy('school_id')
            ->map(fn ($periods) => $periods->pluck('id', 'number')->all());

        foreach ($classes as $class) {
            $assignments = TeachingAssignment::with('subject:id,name')
                ->where('class_id', $class->id)
                ->orderBy('subject_id')
                ->limit(self::SUBJECTS_PER_CLASS)
                ->get();

            foreach ($assignments->values() as $index => $assignment) {
                $subject = $assignment->subject->name;

                $plans = [
                    [...self::UPCOMING[$index], today()->addDays(self::UPCOMING[$index][0])],
                    [...self::PAST[$index], today()->subDays(self::PAST[$index][0])],
                ];

                foreach ($plans as $planIndex => [, $kind, $title, $note, $date]) {
                    // Mục thứ 1 và thứ 3 của mỗi môn gắn tiết (1 đến 5), các mục còn lại không có tiết.
                    $number = ($planIndex + $index) % 2 === 0 ? (($index + $planIndex) % 5) + 1 : null;

                    Homework::create([
                        'school_id' => $class->school_id,
                        'class_id' => $class->id,
                        'subject_id' => $assignment->subject_id,
                        'teacher_id' => $assignment->teacher_id,
                        'kind' => $kind,
                        'period_id' => $number === null ? null : ($periodIds[$class->school_id][$number] ?? null),
                        'title' => ucfirst("{$title} môn {$subject}"),
                        'description' => $note,
                        'due_at' => $date->copy()->startOfDay(),
                    ]);
                }
            }
        }
    }
}