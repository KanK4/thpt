<?php

namespace App\Enums;

enum ScoreStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Published => 'Đã công bố',
        };
    }
}
