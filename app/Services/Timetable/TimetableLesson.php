<?php

namespace App\Services\Timetable;

/** Một tiết học trong ngày của một lớp, đã áp thay đổi theo ngày (nếu có). */
final readonly class TimetableLesson
{
    public const NORMAL = 'normal';

    public const CANCELLED = 'cancelled';

    public const SUBSTITUTE = 'substitute';

    public const ROOM_CHANGED = 'room_changed';

    /**
     * @param string $startTime dạng "07:00"
     * @param string $status một trong các hằng của lớp này
     */
    public function __construct(
        public int $entryId,
        public int $periodNumber,
        public string $startTime,
        public string $endTime,
        public string $subjectName,
        public string $teacherName,
        public ?string $roomName,
        public string $status,
        public ?string $note,
    ) {}

    /** Nhãn chữ cho trạng thái (không truyền đạt ý nghĩa chỉ bằng màu). */
    public function statusLabel(): ?string
    {
        return match ($this->status) {
            self::CANCELLED => 'Nghỉ',
            self::SUBSTITUTE => 'Dạy thay',
            self::ROOM_CHANGED => 'Đổi phòng',
            default => null,
        };
    }
}