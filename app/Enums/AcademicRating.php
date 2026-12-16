<?php

namespace App\Enums;

/** Mức xếp loại kết quả học tập theo Thông tư 22/2021/TT-BGDĐT (thay cho "học lực"). */
enum AcademicRating: string
{
    case Tot = 'tot';
    case Kha = 'kha';
    case Dat = 'dat';
    case ChuaDat = 'chua_dat';

    public function label(): string
    {
        return match ($this) {
            self::Tot => 'Tốt',
            self::Kha => 'Khá',
            self::Dat => 'Đạt',
            self::ChuaDat => 'Chưa đạt',
        };
    }

    /** Hạ một bậc (dùng khi có đúng 1 môn nhận xét Chưa đạt); Đạt và Chưa đạt giữ nguyên. */
    public function lowered(): self
    {
        return match ($this) {
            self::Tot => self::Kha,
            self::Kha => self::Dat,
            self::Dat => self::Dat,
            self::ChuaDat => self::ChuaDat,
        };
    }
}