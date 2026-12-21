<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Services\Scores\SemesterResolver;
use App\Services\Timetable\TimetableAdminService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Thời khóa biểu giáo viên (chỉ xem): tự tổng hợp từ thời khóa biểu lớp. */
final class TimetableTeacherController extends Controller
{
    public function __invoke(Request $request, TimetableAdminService $service, SemesterResolver $resolver): View
    {
        $school = $request->user()->school;
        Gate::authorize('manageTimetable', $school);

        $semesters = $resolver->forSchool($school->id);
        $semester = $resolver->pick($semesters, $request->integer('hk') ?: null);
        $teachers = Teacher::query()->where('school_id', $school->id)->orderBy('full_name')->get();
        $teacher = $teachers->firstWhere('id', $request->integer('gv')) ?? $teachers->first();

        $all = $semester
            ? TimetableEntry::query()->where('school_id', $school->id)->where('semester_id', $semester->id)
                ->with(['schoolClass:id,name', 'subject:id,name', 'teacher:id,full_name', 'room:id,name', 'period:id,number'])->get()
            : collect();
        $mine = $all->where('teacher_id', $teacher?->id);

        // Trùng tiết: một giáo viên có từ hai lớp trong cùng thứ và tiết (dữ liệu nạp ngoài trang xếp lịch).
        $conflicts = $all->groupBy(fn (TimetableEntry $e): string => $e->teacher_id.'-'.$e->day_of_week.'-'.$e->period_id)
            ->filter(fn ($group): bool => $group->count() > 1)->values();

        // Được phân công (lớp thuộc năm học đang xem) nhưng chưa có tiết nào.
        $missing = ($teacher && $semester)
            ? TeachingAssignment::query()->where('teacher_id', $teacher->id)
                ->whereHas('schoolClass', fn ($q) => $q->where('academic_year_id', $semester->academic_year_id))
                ->with(['schoolClass:id,name', 'subject:id,name'])->get()
                ->reject(fn (TeachingAssignment $a): bool => $mine->contains(fn (TimetableEntry $e): bool => $e->class_id === $a->class_id && $e->subject_id === $a->subject_id))
            : collect();

        $days = [1, 2, 3, 4, 5];
        foreach ([6, 7] as $extra) {
            if ($mine->contains('day_of_week', $extra)) {
                $days[] = $extra;
            }
        }

        return view('admin.timetable.teachers', [
            'semesters' => $semesters,
            'semester' => $semester,
            'teachers' => $teachers,
            'teacher' => $teacher,
            'periods' => $service->periods($school->id),
            'cells' => $mine->groupBy(fn (TimetableEntry $e): string => $e->day_of_week.'-'.$e->period_id),
            'days' => $days,
            'dayNames' => TimetableAdminService::DAYS,
            'total' => $mine->count(),
            'classNames' => $mine->pluck('schoolClass.name')->unique()->sort()->values(),
            'conflicts' => $conflicts,
            'missing' => $missing,
        ]);
    }
}
