<?php

namespace App\Enums;

/**
 * Tên hành động ghi trong activity_logs.action (cột chuỗi, tối đa 50 ký tự).
 * Thêm giá trị mới khi có thẻ nhiệm vụ cần ghi nhật ký hoạt động.
 */
enum ActivityAction: string
{
    case SemesterLocked = 'semester.locked';
    case SemesterUnlocked = 'semester.unlocked';

    public function label(): string
    {
        return match ($this) {
            self::SemesterLocked => 'Khóa điểm học kỳ',
            self::SemesterUnlocked => 'Mở khóa điểm học kỳ',
        };
    }
}
