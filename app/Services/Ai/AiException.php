<?php

namespace App\Services\Ai;

use RuntimeException;
use Throwable;

/**
 * Lỗi khi gọi mô hình AI. Thông điệp chỉ để ghi log và KHÔNG chứa khóa API hay nội dung phản hồi;
 * lời báo nhẹ nhàng cho học sinh do AiChatService (nhóm 4) quyết định.
 */
final class AiException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('Chưa cấu hình khóa API của Trợ lý AI.');
    }

    public static function connection(Throwable $previous): self
    {
        return new self('Không kết nối được tới dịch vụ AI (hết thời gian chờ hoặc lỗi mạng).', 0, $previous);
    }

    public static function http(int $status): self
    {
        return new self("Dịch vụ AI trả mã lỗi HTTP {$status}.", $status);
    }

    public static function blocked(string $reason): self
    {
        return new self("Dịch vụ AI từ chối yêu cầu (lý do: {$reason}).");
    }

    public static function emptyResponse(string $finishReason): self
    {
        return new self("Dịch vụ AI không trả nội dung (finishReason: {$finishReason}).");
    }
}