<?php

namespace App\Services\Scores;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;

/**
 * Dữ liệu một bảng nhập điểm: một phân công dạy (lớp + môn) trong một học kỳ.
 * Chỉ để đọc; ghi điểm luôn đi qua ScoreEntryService.
 */
final readonly class ScoreSheet
{
    /**
     * @param Collection<int, Student> $students học sinh của lớp, theo mã học sinh
     * @param array<int, array<string, Score>> $scores điểm theo [student_id]['TX-1']
     * @param int $regularColumns số cột điểm thường xuyên (0 nếu môn không tính điểm số)
     */
    public function __construct(
        public TeachingAssignment $assignment,
        public Semester $semester,
        public Collection $students,
        public array $scores,
        public int $regularColumns,
        public bool $scorable,
    ) {}

    public function score(int $studentId, ScoreType $type, int $seq): ?Score
    {
        return $this->scores[$studentId][$type->value.'-'.$seq] ?? null;
    }

    /** Có cho nhập điểm trên bảng này không: môn tính điểm và học kỳ chưa khóa. */
    public function isEditable(): bool
    {
        return $this->scorable && ! $this->semester->isLocked();
    }

    /** Số ô điểm đang là nháp (để hiện nút công bố). */
    public function draftCount(): int
    {
        $count = 0;

        foreach ($this->scores as $cells) {
            foreach ($cells as $score) {
                if ($score->status === ScoreStatus::Draft) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
