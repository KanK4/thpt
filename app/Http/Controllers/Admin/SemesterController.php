<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScoreStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnlockSemesterRequest;
use App\Models\Score;
use App\Models\Semester;
use App\Services\Scores\SemesterLockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Khóa và mở khóa điểm học kỳ của quản trị trường. Controller mỏng: quyền mở trang do route kiểm
 * (EnsureRole + can:lock/unlock,semester), nghiệp vụ và nhật ký do SemesterLockService.
 */
final class SemesterController extends Controller
{
    public function __construct(
        private readonly SemesterLockService $locks,
    ) {}

    /** Danh sách học kỳ của trường (năm học mới nhất trước), kèm số ô điểm còn là nháp. */
    public function index(Request $request): View
    {
        $semesters = Semester::query()
            ->select('semesters.*')
            ->join('academic_years', 'academic_years.id', '=', 'semesters.academic_year_id')
            ->where('semesters.school_id', $request->user()->school_id)
            ->orderByDesc('academic_years.start_date')
            ->orderBy('semesters.number')
            ->with('academicYear')
            ->get();

        $drafts = Score::query()
            ->where('status', ScoreStatus::Draft->value)
            ->whereIn('semester_id', $semesters->modelKeys())
            ->whereHas('student', fn ($s) => $s->where('status', \App\Enums\StudentStatus::Active->value))
            ->groupBy('semester_id')
            ->selectRaw('semester_id, count(*) as total')
            ->pluck('total', 'semester_id');

        // Chi tiết điểm nháp theo lớp, môn, giáo viên (lớp của năm học chứa học kỳ).
        $draftRows = Score::query()
            ->join('semesters', 'semesters.id', '=', 'scores.semester_id')
            ->join('class_students', fn ($j) => $j->on('class_students.student_id', '=', 'scores.student_id')
                ->on('class_students.academic_year_id', '=', 'semesters.academic_year_id')
                ->whereNull('class_students.left_at'))
            ->join('classes', 'classes.id', '=', 'class_students.class_id')
            ->join('subjects', 'subjects.id', '=', 'scores.subject_id')
            ->leftJoin('teaching_assignments as ta', fn ($j) => $j->on('ta.class_id', '=', 'classes.id')
                ->on('ta.subject_id', '=', 'subjects.id'))
            ->leftJoin('teachers', 'teachers.id', '=', 'ta.teacher_id')
            ->where('scores.status', ScoreStatus::Draft->value)
            ->whereIn('scores.semester_id', $semesters->modelKeys())
            ->groupBy('scores.semester_id', 'classes.id', 'classes.name', 'subjects.id', 'subjects.name', 'teachers.full_name')
            ->orderBy('classes.name')
            ->orderBy('subjects.name')
            ->toBase()
            ->selectRaw('scores.semester_id, classes.name as class_name, subjects.name as subject_name, teachers.full_name as teacher_name, count(*) as total')
            ->get()
            ->groupBy('semester_id');

        return view('admin.semesters.index', [
            'draftRows' => $draftRows,
            'semesters' => $semesters,
            'drafts' => $drafts,
        ]);
    }

    /** Khóa điểm học kỳ; báo số điểm nháp còn lại (khóa không tự công bố). */
    public function lock(Request $request, Semester $semester): RedirectResponse
    {
        $drafts = $this->locks->lock($request->user(), $semester);

        $message = "Đã khóa điểm {$this->describe($semester)}.";

        if ($drafts > 0) {
            $message .= " Còn {$drafts} điểm nháp chưa công bố.";
        }

        return redirect()->route('admin.semesters.index')->with('status', $message);
    }

    /** Mở khóa điểm học kỳ, bắt buộc có lý do. */
    public function unlock(UnlockSemesterRequest $request, Semester $semester): RedirectResponse
    {
        $this->locks->unlock($request->user(), $semester, (string) $request->validated('reason'));

        return redirect()
            ->route('admin.semesters.index')
            ->with('status', "Đã mở khóa điểm {$this->describe($semester)}.");
    }

    private function describe(Semester $semester): string
    {
        return "học kỳ {$semester->number} năm học {$semester->academicYear->name}";
    }
}
