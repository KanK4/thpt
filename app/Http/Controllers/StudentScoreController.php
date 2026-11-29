<?php

namespace App\Http\Controllers;

use App\Models\ClassStudent;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentScoreTableService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang Điểm học tập của học sinh (chỉ đọc): bảng điểm một học kỳ, chỉ điểm đã công bố.
 * Quyền xem do route (EnsureRole + can:view,student). Không tính điểm ở đây: dữ liệu do StudentScoreTableService.
 * Danh sách kỳ: mọi học kỳ của các năm học mà học sinh có lớp. Kỳ mặc định: kỳ chứa hôm nay, không có thì kỳ mới nhất.
 */
final class StudentScoreController extends Controller
{
    public function __invoke(
        Request $request,
        Student $student,
        DashboardService $dashboard,
        StudentScoreTableService $scores,
    ): View {
        $yearIds = ClassStudent::query()->where('student_id', $student->id)->pluck('academic_year_id');

        $semesters = Semester::query()
            ->where('school_id', $student->school_id)
            ->whereIn('academic_year_id', $yearIds)
            ->with('academicYear')
            ->get()
            ->sortBy(fn (Semester $semester): string => sprintf(
                '%s-%02d',
                $semester->academicYear->start_date->toDateString(),
                $semester->number,
            ))
            ->values();

        $requested = $request->integer('semester') ?: null;

        $semester = ($requested === null ? null : $semesters->firstWhere('id', $requested))
            ?? $semesters->first(fn (Semester $item): bool => $item->start_date->lte(today()) && $item->end_date->gte(today()))
            ?? $semesters->last();

        return view('student.scores', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'semesters' => $semesters,
            'semester' => $semester,
            'table' => $semester === null ? null : $scores->build($student, $semester),
        ]);
    }
}