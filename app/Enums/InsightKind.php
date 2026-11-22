<?php

namespace App\Enums;

/**
 * Loại điều cần quan tâm của một môn trong một học kỳ (Thẻ 5).
 * priority: số nhỏ hơn thì quan trọng hơn; mỗi môn chỉ hiện loại ưu tiên cao nhất.
 * level: mức cảnh báo (đỏ, vàng, xanh dương) để giao diện chọn màu.
 */
enum InsightKind: string
{
    case BelowPass = 'below_pass';
    case Declined = 'declined';
    case NearPass = 'near_pass';

    public function priority(): int
    {
        return match ($this) {
            self::BelowPass => 1,
            self::Declined => 2,
            self::NearPass => 3,
        };
    }

    /** @return 'red'|'amber'|'blue' */
    public function level(): string
    {
        return match ($this) {
            self::BelowPass => 'red',
            self::Declined => 'amber',
            self::NearPass => 'blue',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::BelowPass => 'Dưới mức đạt',
            self::Declined => 'Điểm giảm',
            self::NearPass => 'Gần mức đạt',
        };
    }
}