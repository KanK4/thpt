<?php

namespace App\Services\Homework;

use Carbon\CarbonInterface;

/** Các mục báo lịch của lớp trong cùng một ngày. */
final readonly class HomeworkDay
{
    /** @param list<HomeworkItem> $items */
    public function __construct(
        public CarbonInterface $date,
        public array $items,
    ) {}
}