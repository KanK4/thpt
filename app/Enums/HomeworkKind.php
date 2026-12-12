<?php

namespace App\Enums;

enum HomeworkKind: string
{
    case Homework = 'homework';
    case Test = 'test';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Homework => 'Bài tập về nhà',
            self::Test => 'Kiểm tra',
            self::Other => 'Khác',
        };
    }
}