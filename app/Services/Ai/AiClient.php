<?php

namespace App\Services\Ai;

/** Cổng gọi mô hình AI. Bản thật là GeminiClient; test dùng FakeAiClient, không bao giờ gọi mạng. */
interface AiClient
{
    /**
     * @param list<AiChatMessage> $messages theo thứ tự cũ trước, tin cuối là của học sinh
     * @return string câu trả lời (đã cắt khoảng trắng, không rỗng)
     *
     * @throws AiException khi thiếu cấu hình, lỗi mạng, lỗi HTTP, bị chặn hoặc không có nội dung
     */
    public function generate(string $systemPrompt, array $messages): string;
}