<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Student;
use App\Services\Attendance\StudentAttendanceHistoryService;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentAttendanceController extends Controller
{
    /** Trang Chuyên cần. Quyền xem đã được kiểm ở route (EnsureRole + can:view,student). */
    public function __invoke(Request $request, Student $student, StudentAttendanceHistoryService $history, DashboardService $dashboard): View
    {
        $type = AttendanceStatus::tryFrom((string) $request->query('type'));

        return view('student.attendance', [
            'd' => $dashboard->build($student),
            'page' => $history->build($student, $request->integer('semester') ?: null, $type),
            'type' => $type,
            'student' => $student,
        ]);
    }
}
