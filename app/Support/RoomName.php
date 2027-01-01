<?php

namespace App\Support;

/** Tên phòng để hiển thị. */
final class RoomName
{
    /** Thêm chữ "Phòng" phía trước, trừ khi tên đã bắt đầu bằng chữ đó ("Phòng thí nghiệm Lý"). */
    public static function label(string $name, string $prefix = 'Phòng'): string
    {
        return str_starts_with(mb_strtolower($name), 'phòng') ? $name : "{$prefix} {$name}";
    }
}
