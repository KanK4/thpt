<?php

namespace App\Services\Announcements;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\Student;

/** Thông báo riêng về một học sinh, gửi cho em đó và phụ huynh. */
final class FamilyNotice
{
    /** Cùng tiêu đề trong ngày thì thay bằng bản mới, để lưu nhiều lần không dội tin. */
    public static function send(Student $student, int $actorId, int $classId, string $title, string $body): void
    {
        Announcement::query()->where('student_id', $student->id)->where('title', $title)
            ->whereDate('created_at', today())->delete();

        app(AnnouncementService::class)->createForUsers(
            $student->school_id,
            $actorId,
            AnnouncementType::General,
            $title,
            $body,
            $classId,
            array_values(array_map('intval', array_filter([$student->user_id, $student->parent_user_id]))),
            $student->id,
        );
    }
}
