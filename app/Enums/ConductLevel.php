<?php

namespace App\Enums;

/**
 * Mức kết quả rèn luyện (thay cho hạnh kiểm): Tốt, Khá, Đạt, Chưa đạt.
 * rank: số lớn hơn thì mức cao hơn (dùng để so sánh khi tổng hợp cả năm).
 */
enum ConductLevel: string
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

    public function rank(): int
    {
        return match ($this) {
            self::Tot => 3,
            self::Kha => 2,
            self::Dat => 1,
            self::ChuaDat => 0,
        };
    }

    /**
     * Tổng hợp cả năm từ học kỳ I và học kỳ II (học kỳ II quyết định), theo GVCN.md mục 5:
     * - Tốt: II Tốt và I từ Khá trở lên.
     * - Khá: (II Khá, I từ Đạt trở lên) hoặc (II Đạt, I Tốt) hoặc (II Tốt, I Đạt hoặc Chưa đạt).
     * - Đạt: (II Đạt, I Khá/Đạt/Chưa đạt) hoặc (II Khá, I Chưa đạt).
     * - Chưa đạt: các trường hợp còn lại (II Chưa đạt).
     */
    public static function forYear(self $first, self $second): self
    {
        $one = $first->rank();

        return match ($second) {
            self::Tot => $one >= self::Kha->rank() ? self::Tot : self::Kha,
            self::Kha => $one >= self::Dat->rank() ? self::Kha : self::Dat,
            self::Dat => $one === self::Tot->rank() ? self::Kha : self::Dat,
            self::ChuaDat => self::ChuaDat,
        };
    }
}
