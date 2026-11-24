<?php

namespace App\Services\Homework;

use Carbon\CarbonInterface;

/** Một bài tập của lớp, kèm trạng thái hoàn thành của một học sinh. */
final readonly class HomeworkItem
{
    public function __construct(
        public int $homeworkId,
        public string $title,
        public ?string $description,
        public string $subjectName,
        public string $teacherName,
        public CarbonInterface $dueAt,
        public bool $completed,
    ) {}
}