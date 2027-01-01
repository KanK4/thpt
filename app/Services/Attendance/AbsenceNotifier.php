<?php

namespace App\Services\Attendance;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Carbon\CarbonInterface;

/**
 * Báo phụ huynh khi con vắng KHÔNG PHÉP (điểm danh ngày của GVCN hoặc điểm danh tiết của giáo viên bộ môn).
 * Mỗi em một thông báo riêng cho tài khoản phụ huynh của em đó (qua AnnouncementService::createForUsers).
 * Người gọi chỉ truyền em MỚI bị đánh vắng không phép (lưu lại cùng kết quả thì không báo lại).
 * Học sinh chưa có tài khoản phụ huynh thì bỏ qua. Không kiểm quyền: người gọi đã kiểm.
 */
final class AbsenceNotifier
{
    public function __construct(private readonly ?AnnouncementService $announcements = null) {}

    /**
     * @param list<int> $studentIds
     * @param string $where "cả ngày" hoặc "tiết 2 môn Toán"
     * @return int số thông báo đã tạo
     */
    public function notify(SchoolClass $class, User $actor, CarbonInterface $date, array $studentIds, string $where): int
    {
        if ($studentIds === []) {
            return 0;
        }

        $students = Student::query()
            ->where('school_id', $class->school_id)
            ->whereIn('id', $studentIds)
            ->whereNotNull('parent_user_id')
            // Đã có đơn xin nghỉ được duyệt cho ngày này thì không báo "không phép".
            ->whereNotIn('id', LeaveRequest::approvedStudentIds($class->id, $date))
            ->get();

        $service = $this->announcements ?? new AnnouncementService();
        $day = $date->format('d/m/Y');
        $count = 0;

        foreach ($students as $student) {
            $created = $service->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Con vắng không phép ngày {$day}",
                "Học sinh {$student->full_name} (lớp {$class->name}) vắng không phép {$where} ngày {$day}. Phụ huynh vui lòng liên hệ giáo viên nếu cần giải thích hoặc xin phép bổ sung.",
                $class->id,
                [(int) $student->parent_user_id],
                $student->id,
            );

            if ($created !== null) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Xóa thông báo vắng không còn đúng (giáo viên sửa điểm danh, hoặc đơn nghỉ được duyệt).
     *
     * @param list<int> $studentIds
     * @param string|null $where "cả ngày", "tiết 2 môn " hoặc null = mọi thông báo vắng của ngày đó
     */
    public function retract(array $studentIds, CarbonInterface $date, ?string $where = null): void
    {
        if ($studentIds === []) {
            return;
        }

        Announcement::query()
            ->whereIn('student_id', $studentIds)
            ->where('title', 'Con vắng không phép ngày '.$date->format('d/m/Y'))
            ->when($where !== null, fn ($q) => $q->where('body', 'like', "%vắng không phép {$where}%"))
            ->delete();
    }
}
