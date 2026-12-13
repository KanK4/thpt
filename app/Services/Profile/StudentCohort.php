<?php

namespace App\Services\Profile;

use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Khóa học của học sinh (ví dụ "2024–2027"), suy ra từ lớp và năm học gần nhất, không lưu thêm cột.
 * Cấp 3 học 3 năm: năm vào lớp 10 = năm bắt đầu của năm học đang học trừ (khối - 10).
 * Học sinh học lại lớp hoặc chuyển trường thì kết quả có thể lệch.
 */
final class StudentCohort
{
    private const YEARS = 3;

    public function label(Student $student): ?string
    {
        $row = DB::table('class_students')
            ->join('classes', 'classes.id', '=', 'class_students.class_id')
            ->join('academic_years', 'academic_years.id', '=', 'class_students.academic_year_id')
            ->where('class_students.student_id', $student->id)
            ->orderByDesc('academic_years.is_current')
            ->orderByDesc('academic_years.start_date')
            ->orderByDesc('class_students.id')
            ->first(['classes.grade_level', 'academic_years.name', 'academic_years.start_date']);

        if ($row === null) {
            return null;
        }

        $grade = (int) $row->grade_level;
        if ($grade < 10 || $grade > 12) {
            return null;
        }

        $yearStart = preg_match('/^(\d{4})/', (string) $row->name, $match) === 1
            ? (int) $match[1]
            : Carbon::parse($row->start_date)->year;

        $first = $yearStart - ($grade - 10);

        return $first.'–'.($first + self::YEARS);
    }
}