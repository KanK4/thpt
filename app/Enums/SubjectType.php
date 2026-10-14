<?php

namespace App\Enums;

enum SubjectType: string
{
    case Scored = 'score';
    case Commented = 'comment';

    public function label(): string
    {
        return match ($this) {
            self::Scored => 'Môn tính điểm',
            self::Commented => 'Môn nhận xét',
        };
    }
}
