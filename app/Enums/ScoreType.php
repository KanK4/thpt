<?php

namespace App\Enums;

enum ScoreType: string
{
    case Regular = 'TX';
    case Midterm = 'GK';
    case Final = 'CK';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Thường xuyên',
            self::Midterm => 'Giữa kỳ',
            self::Final => 'Cuối kỳ',
        };
    }
}
