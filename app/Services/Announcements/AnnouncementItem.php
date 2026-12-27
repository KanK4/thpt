<?php

namespace App\Services\Announcements;

use App\Enums\AnnouncementType;
use Carbon\CarbonInterface;

/** Một thông báo trong hộp thư của một người dùng, kèm trạng thái đã đọc của riêng người đó. */
final readonly class AnnouncementItem
{
    public function __construct(
        public int $announcementId,
        public AnnouncementType $type,
        public string $title,
        public ?string $body,
        public CarbonInterface $createdAt,
        public ?CarbonInterface $readAt,
        public ?int $classId = null,
        public ?int $studentId = null,
    ) {}

    public function isRead(): bool
    {
        return $this->readAt !== null;
    }
}