<?php

namespace App\Services\Students;

use App\Models\ClassStudent;
use App\Models\Student;

/** GVCN của lớp học sinh đang học (lớp ở năm học mới nhất, chưa rời). Chỉ đọc; quyền xem do route. */
final class HomeroomContactService
{
    /** @return array{class: string, name: ?string, phone: ?string, tel: ?string}|null */
    public function for(Student $student): ?array
    {
        $row = ClassStudent::query()
            ->select('class_students.*')
            ->join('academic_years', 'academic_years.id', '=', 'class_students.academic_year_id')
            ->where('class_students.student_id', $student->id)
            ->whereNull('class_students.left_at')
            ->orderByDesc('academic_years.start_date')
            ->with('schoolClass.homeroomTeacher')
            ->first();

        if ($row === null || $row->schoolClass === null) {
            return null;
        }

        $teacher = $row->schoolClass->homeroomTeacher;
        $phone = trim((string) $teacher?->phone) ?: null;

        return [
            'class' => $row->schoolClass->name,
            'name' => $teacher?->full_name,
            'phone' => $phone,
            'tel' => $phone === null ? null : preg_replace('/[^0-9+]/', '', $phone),
        ];
    }
}
