<?php

namespace App\Services\Goals;

/** Tiến độ một mục tiêu của học sinh trong một học kỳ (so ĐTB đã công bố với mục tiêu). */
final readonly class GoalProgress
{
    /**
     * @param string $target mục tiêu dạng một chữ số thập phân, ví dụ "8.0"
     * @param string|null $current ĐTB hiện có (ví dụ "7.9"), null nếu chưa có điểm đã công bố
     * @param bool $provisional true nếu ĐTB hiện có còn là tạm tính
     */
    public function __construct(
        public int $goalId,
        public ?int $subjectId,
        public string $label,
        public string $target,
        public ?string $current,
        public bool $provisional,
    ) {}

    public function reached(): bool
    {
        return $this->current !== null && self::tenths($this->current) >= self::tenths($this->target);
    }

    /** Phần trăm đạt được, từ 0 đến 100. */
    public function percent(): int
    {
        if ($this->current === null) {
            return 0;
        }

        return min(100, intdiv(self::tenths($this->current) * 100, self::tenths($this->target)));
    }

    /** Còn thiếu bao nhiêu điểm, dấu phẩy (ví dụ "0,6"); null nếu đã đạt hoặc chưa có điểm. */
    public function remaining(): ?string
    {
        if ($this->current === null || $this->reached()) {
            return null;
        }

        $gap = self::tenths($this->target) - self::tenths($this->current);

        return sprintf('%d,%d', intdiv($gap, 10), $gap % 10);
    }

    /** Điểm luôn có dạng "8.3", nên bỏ dấu chấm là ra số phần mười. */
    private static function tenths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }
}