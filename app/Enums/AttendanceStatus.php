<?php

namespace App\Enums;

/**
 * Trạng thái điểm danh của một học sinh trong một ngày. "Có mặt" KHÔNG lưu thành dòng:
 * ngày đã điểm danh mà học sinh không có dòng nào nghĩa là có mặt.
 */
enum AttendanceStatus: string
{
    case Excused = 'excused';
    case Unexcused = 'unexcused';
    case Late = 'late';

    public function label(): string
    {
        return match ($this) {
            self::Excused => 'Vắng có phép',
            self::Unexcused => 'Vắng không phép',
            self::Late => 'Đi muộn',
        };
    }

    /** Vắng mặt cả buổi (đi muộn vẫn tính là có đi học). */
    public function isAbsence(): bool
    {
        return match ($this) {
            self::Excused, self::Unexcused => true,
            self::Late => false,
        };
    }
}
