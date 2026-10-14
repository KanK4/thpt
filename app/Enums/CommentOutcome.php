<?php

namespace App\Enums;

enum CommentOutcome: string
{
    case Pass = 'pass';
    case Fail = 'fail';

    public function label(): string
    {
        return match ($this) {
            self::Pass => 'Đạt',
            self::Fail => 'Chưa đạt',
        };
    }
}
