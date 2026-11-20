<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    /**
     * Quyền xem đã được kiểm ở route (EnsureRole + can:view). Tham số Student phải có kiểu
     * để Laravel nạp Model cho middleware 'can'.
     * Kỳ hiển thị: ?semester=ID (ngoài danh sách kỳ có điểm thì DashboardService bỏ qua và dùng kỳ mặc định).
     */
    public function __invoke(Request $request, Student $student, DashboardService $dashboard): View
    {
        return view('student.dashboard', [
            'd' => $dashboard->build($student, $request->integer('semester') ?: null),
            'student' => $student,
        ]);
    }
}