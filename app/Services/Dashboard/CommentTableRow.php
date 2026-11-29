<?php

namespace App\Services\Dashboard;

use App\Enums\CommentOutcome;

/** Một dòng bảng điểm của môn nhận xét (chỉ kết quả đã công bố). */
final readonly class CommentTableRow
{
    public function __construct(
        public int $subjectId,
        public string $subjectName,
        public ?CommentOutcome $result,
    ) {}
}