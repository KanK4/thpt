<?php

namespace App\Services\Dashboard;

/** ĐTB một môn trong một học kỳ (chỉ tính điểm đã công bố). */
final readonly class SubjectAverage
{
    /**
     * @param string $average ví dụ "8.3"
     * @param bool $provisional true nếu chưa đủ điểm hoặc chưa kiểm được số cột, nên chỉ là tạm tính
     */
    public function __construct(
        public int $subjectId,
        public string $subjectName,
        public string $average,
        public bool $provisional,
    ) {}
}