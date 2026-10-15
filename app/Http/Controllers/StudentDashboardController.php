<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\Dashboard\DemoDashboardData;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    /**
     * Quyền xem đã được kiểm ở route (EnsureRole + can:view). Tham số Student phải có kiểu
     * để Laravel nạp Model cho middleware 'can'.
     * TẠM: vẫn dùng dữ liệu mẫu; Thẻ 4 sẽ thay bằng DashboardService theo $student.
     */
    public function __invoke(Student $student, DemoDashboardData $data): View
    {
        return view('student.dashboard', ['d' => $data->get(), 'student' => $student]);
    }
}
