<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Services\Attendance\LeaveRequestService;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Đơn xin nghỉ phía gia đình. Quyền xem do route; quyền gửi, rút do LeaveRequestService kiểm lại. */
class StudentLeaveController extends Controller
{
    public function index(Request $request, Student $student, DashboardService $dashboard): View
    {
        return view('student.leave', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'canSend' => $request->user()->hasRole(Role::Guardian),
            'leaves' => LeaveRequest::query()->where('student_id', $student->id)->orderByDesc('id')->limit(50)->get(),
            'earliest' => today()->subDays((int) config('attendance.leave_back_days'))->toDateString(),
        ]);
    }

    public function store(Request $request, Student $student, LeaveRequestService $service): RedirectResponse
    {
        $data = $request->validate([
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['from_date' => 'Từ ngày', 'to_date' => 'Đến ngày', 'reason' => 'Lý do']);

        $service->submit(
            $request->user(),
            $student,
            Carbon::createFromFormat('!Y-m-d', $data['from_date']),
            Carbon::createFromFormat('!Y-m-d', $data['to_date']),
            $data['reason'],
        );

        return redirect()->route('student.leave', $student)->with('status', 'Đã gửi đơn. Giáo viên chủ nhiệm sẽ duyệt.');
    }

    public function destroy(Request $request, Student $student, LeaveRequest $leave, LeaveRequestService $service): RedirectResponse
    {
        $service->cancel($request->user(), $student, $leave);

        return redirect()->route('student.leave', $student)->with('status', 'Đã rút đơn.');
    }
}
