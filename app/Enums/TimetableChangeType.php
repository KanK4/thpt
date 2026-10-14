<?php

namespace App\Enums;

enum TimetableChangeType: string
{
    case Cancelled = 'cancelled';
    case Substitute = 'substitute';
    case RoomChanged = 'room_changed';

    public function label(): string
    {
        return match ($this) {
            self::Cancelled => 'Nghỉ học',
            self::Substitute => 'Dạy thay',
            self::RoomChanged => 'Đổi phòng',
        };
    }
}
