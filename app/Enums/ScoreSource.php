<?php

namespace App\Enums;

enum ScoreSource: string
{
    case Semester1 = 'semester_1';
    case Semester2 = 'semester_2';
    case Year = 'year';

    public function label(): string
    {
        return match ($this) {
            self::Semester1 => 'Học kỳ 1',
            self::Semester2 => 'Học kỳ 2',
            self::Year => 'Cả năm',
        };
    }
}
