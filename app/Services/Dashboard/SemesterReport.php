<?php

namespace App\Services\Dashboard;

use App\Models\Semester;

/** Kết quả học tập của một học sinh trong một học kỳ. */
final readonly class SemesterReport
{
    /**
     * @param list<SubjectAverage> $subjects theo mã môn tăng dần
     * @param string|null $overall ĐTB chung, null nếu chưa có môn nào
     * @param bool $provisional true nếu có môn đang tạm tính
     */
    public function __construct(
        public Semester $semester,
        public ?int $gradeLevel,
        public array $subjects,
        public ?string $overall,
        public bool $provisional,
    ) {}
}