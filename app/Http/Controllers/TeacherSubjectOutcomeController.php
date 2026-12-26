<?php

namespace App\Http\Controllers;

use App\Enums\SubjectType;
use App\Models\CommentResult;
use App\Models\TeachingAssignment;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\CommentOutcomeService;
use App\Services\Subject\SubjectCommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class TeacherSubjectOutcomeController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly SubjectCommentService $comments,
        private readonly CommentOutcomeService $outcomes,
    ) {}

    public function show(Request $request, TeachingAssignment $assignment): View
    {
        [$semesters, $semester] = $this->context($request, $assignment);
        $rows = $this->comments->forAssignment($assignment, $semester);
        $results = CommentResult::query()->where('subject_id', $assignment->subject_id)->where('semester_id', $semester->id)
            ->whereIn('student_id', array_map(fn ($r) => $r['student']->id, $rows))->get()->keyBy('student_id');

        return view('teacher.subject.outcomes', compact('assignment', 'semesters', 'semester', 'rows', 'results'));
    }

    public function store(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        [, $semester] = $this->context($request, $assignment);
        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'in:pass,fail'],
            'action' => ['required', 'in:save,publish,unpublish'],
        ]);
        $ids = array_map(fn ($r) => (int) $r['student']->id, $this->comments->forAssignment($assignment, $semester));
        $count = $this->outcomes->apply($request->user(), $assignment, $semester, $ids, $data['items'] ?? [], $data['action']);
        $verb = ['save' => 'Đã lưu', 'publish' => 'Đã công bố', 'unpublish' => 'Đã thu hồi'][$data['action']];

        return redirect()->route('teacher.subject.outcomes', ['assignment' => $assignment, 'semester' => $semester->id])
            ->with('status', "{$verb} kết quả của {$count} học sinh.");
    }

    private function context(Request $request, TeachingAssignment $assignment): array
    {
        $assignment->loadMissing(['schoolClass', 'subject']);
        abort_unless($assignment->subject->type === SubjectType::Commented, 404);
        $semesters = $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $assignment->schoolClass->academic_year_id)->sortBy('number')->values();
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);
        abort_if($semester === null, 404);

        return [$semesters, $semester];
    }
}
