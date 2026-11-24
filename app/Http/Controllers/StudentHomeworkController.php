<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use App\Services\Homework\HomeworkService;
use Illuminate\View\View;

/**
 * Trang Bài tập của học sinh (chỉ đọc): sắp đến hạn và đã quá hạn.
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
        ]);
    }
}