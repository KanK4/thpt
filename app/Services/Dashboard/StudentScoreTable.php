<?php

namespace App\Services\Dashboard;

use App\Models\Semester;

/** Bảng điểm của một học sinh trong một học kỳ (chỉ điểm đã công bố). */
final readonly class StudentScoreTable
{
    /**
     * @param list<ScoreTableRow> $scored môn tính điểm, theo tên môn
     * @param list<CommentTableRow> $commented môn nhận xét, theo tên môn
     * @param string|null $overall ĐTB chung, null nếu chưa có môn nào có điểm
     */
    public function __construct(
        public Semester $semester,
        public ?int $gradeLevel,
        public array $scored,
        public array $commented,
        public ?string $overall,
        public bool $provisional,
    ) {}

    /** Có ít nhất một điểm hoặc kết quả đã công bố không. */
    public function hasData(): bool
    {
        foreach ($this->scored as $row) {
            if ($row->average !== null) {
                return true;
            }
        }

        foreach ($this->commented as $row) {
            if ($row->result !== null) {
                return true;
            }
        }

        return false;
    }
}