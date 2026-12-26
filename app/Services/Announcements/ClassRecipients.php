<?php

namespace App\Services\Announcements;

use App\Models\ClassStudent;
use App\Models\Student;

/** Tài khoản học sinh và phụ huynh của những em đang học trong lớp. */
final class ClassRecipients
{
    /** @return list<int> */
    public static function ids(int $classId): array
    {
        $students = ClassStudent::query()->where('class_id', $classId)->whereNull('left_at')->pluck('student_id');

        return Student::query()->whereIn('id', $students)->get(['user_id', 'parent_user_id'])
            ->flatMap(fn (Student $s): array => [$s->user_id, $s->parent_user_id])
            ->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }
}
