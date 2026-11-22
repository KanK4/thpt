<?php

namespace App\Services\Goals;

use App\Enums\ScoreSource;

/** Điểm tổ hợp tham khảo của một tổ hợp học sinh quan tâm (chỉ từ điểm đã công bố). */
final readonly class CombinationResult
{
    public const MAX_TOTAL = '30.0';

    /**
     * @param list<array{subject_id: int, name: string, average: string}> $parts các môn đã có điểm, theo tên môn
     * @param string|null $total tổng điểm (ví dụ "22.7"); null nếu còn môn thiếu điểm
     * @param list<string> $missing tên các môn chưa có điểm theo nguồn đã chọn
     * @param bool $provisional true nếu có môn dùng ĐTB tạm tính
     */
    public function __construct(
        public int $combinationId,
        public string $code,
        public string $name,
        public ScoreSource $source,
        public ?int $academicYearId,
        public array $parts,
        public ?string $total,
        public array $missing,
        public bool $provisional,
    ) {}

    public function complete(): bool
    {
        return $this->total !== null;
    }
}