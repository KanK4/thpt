<?php

namespace App\Services\Homework;

use App\Enums\HomeworkKind;
use Carbon\CarbonInterface;

/** Một mục báo lịch của lớp (bài tập về nhà, kiểm tra hoặc việc khác). */
final readonly class HomeworkItem
{
    public function __construct(
        public int $homeworkId,
        public HomeworkKind $kind,
        public string $title,
        public ?string $description,
        public string $subjectName,
        public string $teacherName,
        public CarbonInterface $dueAt,
        public ?int $periodNumber,
        public ?string $periodStart,
        public ?string $periodEnd,
    ) {}
}