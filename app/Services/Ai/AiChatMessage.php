<?php

namespace App\Services\Ai;

use App\Enums\MessageRole;

/** Một tin trong hội thoại gửi cho mô hình AI (vai học sinh hoặc trợ lý). */
final readonly class AiChatMessage
{
    public function __construct(
        public MessageRole $role,
        public string $content,
    ) {}
}