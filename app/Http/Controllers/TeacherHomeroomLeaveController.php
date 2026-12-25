<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Services\Attendance\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** GVCN xem và duyệt đơn xin nghỉ của lớp. Quyền trên lớp do route (can:manageHomeroom,schoolClass). */
final class TeacherHomeroomLeaveController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        $all = LeaveRequest::query()
            ->where('class_id', $schoolClass->id)
            ->with('student:id,full_name,student_code')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return view('teacher.homeroom.leave', [
            'class' => $schoolClass,
            'pending' => $all->where('status', LeaveStatus::Pending)->values(),
            'done' => $all->where('status', '!=', LeaveStatus::Pending)->values(),
        ]);
    }

    public function decide(Request $request, SchoolClass $schoolClass, LeaveRequest $leave, LeaveRequestService $service): RedirectResponse
    {
        abort_unless((int) $leave->class_id === (int) $schoolClass->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['note' => 'Lời nhắn']);

        $approve = $data['decision'] === 'approve';
        $service->decide($request->user(), $leave, $approve, $data['note'] ?? null);

        return redirect()
            ->route('teacher.homeroom.leave', $schoolClass)
            ->with('status', $approve ? 'Đã duyệt đơn.' : 'Đã từ chối đơn.');
    }
}
