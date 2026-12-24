<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentResultService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentResultController extends Controller
{
    /**
     * Trang Kết quả và nhận xét (học sinh, phụ huynh, admin chỉ xem).
     * Quyền xem đã được kiểm ở route (EnsureRole + can:view,student).
     * $d chỉ để layout hiện tên, lớp và số thông báo (lấy từ DashboardService như các trang khác).
     */
    public function __invoke(Request $request, Student $student, StudentResultService $results, DashboardService $dashboard): View
    {
        $page = $results->build($student, $request->integer('semester') ?: null);

        return view('student.results', [
            'd' => $dashboard->build($student, $page['semester']['id'] ?? null),
            'page' => $page,
            'student' => $student,
        ]);
    }
}
