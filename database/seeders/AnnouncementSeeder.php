<?php

namespace Database\Seeders;

use App\Enums\AnnouncementType;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\ClassStudent;
use App\Models\Student;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: vài thông báo cho 5 học sinh đầu danh sách và phụ huynh của họ.
 * Thông báo mẫu có created_by = null (thông báo thật do giáo viên công bố điểm luôn có created_by),
 * nên chạy lại seeder chỉ xóa và nạp lại đúng nhóm này (người nhận xóa theo nhờ khóa ngoại).
 * HS001 (student_code 001) đã đọc 2 thông báo cũ nhất, còn 2 chưa đọc; các tài khoản khác chưa đọc gì.
 * Chạy sau AcademicSeeder, PeopleSeeder và HomeworkSeeder.
 */
class AnnouncementSeeder extends Seeder
{
    private const STUDENT_COUNT = 5;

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

        Announcement::where('school_id', $year->school_id)->whereNull('created_by')->delete();

        $students = Student::orderBy('student_code')->limit(self::STUDENT_COUNT)->get();
        $first = $students->first();

        if ($first === null) {
            return;
        }

        $enrollment = ClassStudent::with('schoolClass:id,name')
            ->where('student_id', $first->id)
            ->where('academic_year_id', $year->id)
            ->first();

        $classId = $enrollment?->class_id;
        $className = $enrollment?->schoolClass->name ?? 'của bạn';

        $everyone = $this->accounts($students);
        $firstFamily = $this->accounts($students->take(1));

        $plans = [
            [AnnouncementType::General, 'Họp phụ huynh đầu học kỳ', 'Nhà trường họp phụ huynh vào sáng thứ Bảy tuần này tại hội trường.', null, $everyone, 6],
            [AnnouncementType::Timetable, 'Thời khóa biểu có thay đổi', "Lớp {$className} có thay đổi tiết học trong tuần này, xem chi tiết ở trang Thời khóa biểu.", $classId, $firstFamily, 3],
            [AnnouncementType::Homework, 'Bài tập mới: Toán', "Lớp {$className} có bài tập Toán mới, xem hạn nộp ở trang Bài tập.", $classId, $firstFamily, 2],
            [AnnouncementType::GradesPublished, 'Điểm mới: Toán', "Lớp {$className} có điểm mới môn Toán học kỳ 1.", $classId, $firstFamily, 1],
        ];

        $service = new AnnouncementService();
        $created = [];

        foreach ($plans as [$type, $title, $body, $targetClassId, $userIds, $daysAgo]) {
            $announcement = $service->createForUsers($year->school_id, null, $type, $title, $body, $targetClassId, $userIds);

            if ($announcement === null) {
                continue;
            }

            Announcement::whereKey($announcement->id)->update(['created_at' => now()->subDays($daysAgo)]);
            $created[] = $announcement;
        }

        $reader = $first->user;

        if ($reader !== null) {
            foreach (array_slice($created, 0, 2) as $announcement) {
                $service->markRead($reader, $announcement);
            }
        }
    }

    /**
     * Tài khoản học sinh và phụ huynh (bỏ trống).
     *
     * @param Collection<int, Student> $students
     * @return list<int>
     */
    private function accounts(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $student): array => [$student->user_id, $student->parent_user_id])
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}