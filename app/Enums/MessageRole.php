<?php

namespace App\Enums;

enum MessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Học sinh',
            self::Assistant => 'Trợ lý AI',
        };
    }
}
