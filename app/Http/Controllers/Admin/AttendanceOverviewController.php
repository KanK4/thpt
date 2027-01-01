<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\PeriodAttendance;
use App\Models\SchoolClass;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Theo dõi chuyên cần (theo ngày và theo tiết) và đơn xin nghỉ toàn trường. Chỉ đọc. */
final class AttendanceOverviewController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;
        $input = (string) $request->query('ngay', '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) && strtotime($input) !== false
            ? Carbon::parse($input) : today();
        $status = LeaveStatus::tryFrom((string) $request->query('don', 'pending'));

        $classes = SchoolClass::query()
            ->where('school_id', $schoolId)
            ->whereHas('academicYear', fn ($y) => $y->where('is_current', true))
            ->with('homeroomTeacher:id,full_name')
            ->orderBy('grade_level')->orderBy('name')
            ->get();

        $taken = DB::table('attendance_days')
            ->whereIn('class_id', $classes->modelKeys())
            ->whereDate('attendance_date', $date->toDateString())
            ->pluck('class_id')->flip();

        $rows = Attendance::query()
            ->where('school_id', $schoolId)
            ->whereDate('attendance_date', $date->toDateString())
            ->with(['student:id,full_name,student_code', 'schoolClass:id,name'])
            ->get()
            ->sortBy(fn (Attendance $a) => ($a->schoolClass->name ?? '').' '.$a->student->full_name)
            ->values();

        // Điểm danh theo tiết của giáo viên bộ môn trong cùng ngày.
        $periodRows = PeriodAttendance::query()
            ->where('school_id', $schoolId)
            ->whereDate('attendance_date', $date->toDateString())
            ->with(['student:id,full_name', 'schoolClass:id,name', 'subject:id,name', 'period:id,number'])
            ->get()
            ->sortBy(fn (PeriodAttendance $a) => sprintf('%s %02d %s', $a->schoolClass->name ?? '', $a->period->number, $a->student->full_name))
            ->values();

        $leaves = LeaveRequest::query()
            ->where('school_id', $schoolId)
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->with(['student:id,full_name', 'schoolClass:id,name'])
            ->orderByDesc('from_date')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.attendance.index', [
            'date' => $date,
            'status' => $status,
            'classes' => $classes,
            'taken' => $taken,
            'rows' => $rows,
            'periodRows' => $periodRows,
            'byClass' => $rows->groupBy('class_id'),
            'leaves' => $leaves,
        ]);
    }
}
