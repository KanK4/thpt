<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentAnalysisController extends Controller
{
    /**
     * Trang Phân tích: liệt kê đầy đủ các môn cần quan tâm của kỳ đang xem.
     * Quyền xem đã được kiểm ở route (EnsureRole + can:view,student), giống trang Tổng quan.
     * Dùng lại DashboardService (khóa alerts, semester, years, terms) nên không tính điểm ở đây.
     * Kỳ hiển thị: ?semester=ID (ngoài danh sách kỳ có điểm thì dùng kỳ mặc định).
     */
    public function __invoke(Request $request, Student $student, DashboardService $dashboard): View
    {
        return view('student.analysis', [
            'd' => $dashboard->build($student, $request->integer('semester') ?: null),
            'student' => $student,
        ]);
    }
}