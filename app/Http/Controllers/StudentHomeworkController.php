<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use App\Services\Homework\HomeworkService;
use Illuminate\View\View;

/**
 * Trang "Lịch bài tập & kiểm tra" của học sinh (chỉ đọc): các mục sắp tới và đã qua, gom theo ngày.
 * Quyền xem do route (EnsureRole + can:view,student). Không tính gì ở đây: dữ liệu do HomeworkService.
 */
final class StudentHomeworkController extends Controller
{
    public function __invoke(Student $student, DashboardService $dashboard, HomeworkService $homework): View
    {
        return view('student.homework', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'homework' => $homework->forStudent($student),
            'done' => \App\Models\HomeworkStatus::query()->where('student_id', $student->id)
                ->whereNotNull('completed_at')->pluck('homework_id')->flip(),
        ]);
    }
}