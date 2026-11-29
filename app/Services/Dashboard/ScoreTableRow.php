<?php

namespace App\Services\Dashboard;

/** Một dòng bảng điểm của môn tính điểm (chỉ điểm đã công bố). */
final readonly class ScoreTableRow
{
    /**
     * @param list<string|null> $regular điểm TX theo thứ tự cột; null là ô chưa có điểm đã công bố
     * @param string|null $average ĐTB môn ("7.9"), null nếu chưa có điểm nào
     * @param bool $provisional true nếu ĐTB còn là tạm tính
     */
    public function __construct(
        public int $subjectId,
        public string $subjectName,
        public array $regular,
        public ?string $midterm,
        public ?string $final,
        public ?string $average,
        public bool $provisional,
    ) {}
}