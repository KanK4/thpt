<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Graduated = 'graduated';
    case Dropped = 'dropped';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Đang học',
            self::Transferred => 'Chuyển trường',
            self::Graduated => 'Đã tốt nghiệp',
            self::Dropped => 'Thôi học',
        };
    }
}
