<?php

namespace App\Http\Controllers;

use App\Enums\SubjectType;
use App\Http\Requests\Goals\SaveGoalRequest;
use App\Models\Goal;
use App\Models\Student;
use App\Models\Subject;
use App\Services\Dashboard\DashboardService;
use App\Services\Goals\GoalService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang Mục tiêu của học sinh. Controller mỏng: quyền xem do route (EnsureRole + can:view,student),
 * quyền ghi do route (EnsureRole + can:manage,student) và GoalService (StudentPolicy::manage).
 */
final class StudentGoalController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly GoalService $goals,
    ) {}

    public function index(Request $request, Student $student, DashboardService $dashboard): View
    {
        $semesters = $this->semesters->forSchool($student->school_id);
        $semester = $semesters->firstWhere('id', $request->integer('semester') ?: null)
            ?? SemesterResolver::current($semesters);
        $canManage = $request->user()->can('manage', $student);

        $goals = $semester === null
            ? collect()
            : Goal::query()
                ->where('student_id', $student->id)
                ->where('semester_id', $semester->id)
                ->with('subject:id,name')
                ->get()
                ->sortBy(fn (Goal $goal): string => ($goal->subject_id === null ? '0|' : '1|').($goal->subject->name ?? ''))
                ->values();

        $subjects = $canManage
            ? Subject::query()
                ->where('school_id', $student->school_id)
                ->where('type', SubjectType::Scored->value)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return view('student.goals', [
            'd' => $dashboard->build($student, $semester?->id),
            'student' => $student,
            'semesters' => $semesters,
            'semester' => $semester,
            'goals' => $goals,
            'subjects' => $subjects,
            'canManage' => $canManage,
        ]);
    }

    public function store(SaveGoalRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();

        $semester = $this->semesters
            ->forSchool($student->school_id)
            ->firstWhere('id', (int) $data['semester_id']);

        abort_if($semester === null, 404);

        $this->goals->save(
            $request->user(),
            $student,
            $semester,
            isset($data['subject_id']) ? (int) $data['subject_id'] : null,
            (string) $data['target_value'],
        );

        return $this->back($student, $semester->id, 'Đã lưu mục tiêu.');
    }

    public function destroy(Request $request, Student $student, Goal $goal): RedirectResponse
    {
        abort_unless($goal->student_id === $student->id, 404);

        $this->goals->delete($request->user(), $student, $goal);

        return $this->back($student, (int) $goal->semester_id, 'Đã xóa mục tiêu.');
    }

    private function back(Student $student, int $semesterId, string $message): RedirectResponse
    {
        return redirect()
            ->route('student.goals', ['student' => $student, 'semester' => $semesterId])
            ->with('status', $message);
    }
}