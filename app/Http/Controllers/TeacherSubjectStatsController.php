<?php

namespace App\Http\Controllers;

use App\Models\TeachingAssignment;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\SubjectStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thống kê môn mình dạy cho một lớp. Vai trò do route (EnsureRole), quyền trên phân công do
 * can:view,assignment (TeachingAssignmentPolicy). Chỉ đọc, chỉ điểm đã công bố.
 */
final class TeacherSubjectStatsController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly SubjectStatsService $stats,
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

        return view('teacher.subject.stats', [
            'assignment' => $assignment,
            'class' => $assignment->schoolClass,
            'subject' => $assignment->subject,
            'semesters' => $semesters,
            'semester' => $semester,
            'stats' => $this->stats->build($assignment, $semester, $semesters),
        ]);
    }
}
