<?php

namespace App\Services\Analysis;

use App\Enums\InsightKind;

/** Một điều cần quan tâm về một môn trong một học kỳ (chỉ dựa trên điểm đã công bố). */
final readonly class Insight
{
    /**
     * @param string $average ĐTB môn kỳ đang xem, ví dụ "4.8"
     * @param string|null $previousAverage ĐTB môn kỳ liền trước nếu có
     * @param bool $provisional true nếu số liệu dùng để kết luận còn là tạm tính
     */
    public function __construct(
        public InsightKind $kind,
        public int $subjectId,
        public string $subjectName,
        public string $average,
        public ?string $previousAverage,
        public bool $provisional,
    ) {}

    /** Lời nhắn nhẹ nhàng cho học sinh và phụ huynh (số thập phân dùng dấu phẩy). */
    public function message(): string
    {
        $average = self::vn($this->average);

        $text = match ($this->kind) {
            InsightKind::BelowPass => "{$this->subjectName}: điểm trung bình {$average} đang dưới mức đạt, nên ưu tiên ôn lại môn này.",
            InsightKind::Declined => "{$this->subjectName}: điểm trung bình giảm {$this->declineAmount()} so với học kỳ trước ({$this->previousVn()} xuống {$average}).",
            InsightKind::NearPass => "{$this->subjectName}: điểm trung bình {$average} đang gần mức đạt, cần giữ vững.",
        };

        return $this->provisional ? $text.' (tạm tính)' : $text;
    }

    private function declineAmount(): string
    {
        $diff = self::tenths((string) $this->previousAverage) - self::tenths($this->average);

        return sprintf('%d,%d', intdiv($diff, 10), $diff % 10);
    }

    private function previousVn(): string
    {
        return self::vn((string) $this->previousAverage);
    }

    private static function vn(string $number): string
    {
        return str_replace('.', ',', $number);
    }

    /** ĐTB luôn có dạng "8.3" (GradeCalculator), nên bỏ dấu chấm là ra số phần mười. */
    private static function tenths(string $average): int
    {
        return (int) str_replace('.', '', $average);
    }
}