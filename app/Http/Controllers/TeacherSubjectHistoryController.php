<?php

namespace App\Http\Controllers;

use App\Enums\ScoreAuditAction;
use App\Models\TeachingAssignment;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\SubjectScoreHistoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lịch sử sửa điểm của môn mình dạy cho một lớp. Vai trò do route (EnsureRole), quyền trên phân công do
 * can:view,assignment (TeachingAssignmentPolicy). Chỉ đọc. Tham số: ?semester=, ?action= (hành động lạ thì bỏ qua).
 */
final class TeacherSubjectHistoryController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly SubjectScoreHistoryService $history,
    ) {}

    public function show(Request $request, TeachingAssignment $assignment): View
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $semesters = $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $assignment->schoolClass->academic_year_id)
            ->sortBy('number')
            ->values();
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $raw = $request->query('action');
        $action = is_string($raw) ? ScoreAuditAction::tryFrom($raw) : null;

        return view('teacher.subject.history', [
            'assignment' => $assignment,
            'class' => $assignment->schoolClass,
            'subject' => $assignment->subject,
            'semesters' => $semesters,
            'semester' => $semester,
            'action' => $action,
            'actions' => ScoreAuditAction::cases(),
            'data' => $this->history->build($assignment, $semester, $action),
            'limit' => SubjectScoreHistoryService::LIMIT,
        ]);
    }
}
