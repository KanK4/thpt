<?php

namespace App\Services\Ai;

use Throwable;

/** Bản giả của AiClient cho test: trả câu trả lời cố định (hoặc ném lỗi) và ghi lại các lần gọi. */
final class FakeAiClient implements AiClient
{
    /** @var list<array{system: string, messages: list<AiChatMessage>}> */
    public array $calls = [];

    public function __construct(private readonly string|Throwable $reply = 'Day la cau tra loi gia.') {}

    public function generate(string $systemPrompt, array $messages): string
    {
        $this->calls[] = ['system' => $systemPrompt, 'messages' => $messages];

        if ($this->reply instanceof Throwable) {
            throw $this->reply;
        }

        return $this->reply;
    }
}