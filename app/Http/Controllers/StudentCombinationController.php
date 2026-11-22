<?php

namespace App\Http\Controllers;

use App\Enums\ScoreSource;
use App\Http\Requests\Goals\SaveCombinationRequest;
use App\Models\Combination;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Services\Dashboard\DashboardService;
use App\Services\Goals\CombinationChoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang Tổ hợp xét tuyển của học sinh. Controller mỏng: quyền xem do route (EnsureRole + can:view,student),
 * quyền ghi do route (EnsureRole + can:manage,student) và CombinationChoiceService (StudentPolicy::manage).
 * Điểm tổ hợp lấy từ DashboardService (khóa combinations), không tính điểm ở đây.
 */
final class StudentCombinationController extends Controller
{
    public function __construct(
        private readonly CombinationChoiceService $choices,
    ) {}

    public function index(Request $request, Student $student, DashboardService $dashboard): View
    {
        $d = $dashboard->build($student);
        $canManage = $request->user()->can('manage', $student);

        $choices = StudentCombination::query()
            ->where('student_id', $student->id)
            ->with('combination:id,code,name')
            ->get()
            ->sortBy(fn (StudentCombination $choice): string => $choice->combination->code)
            ->values();

        return view('student.combinations', [
            'd' => $d,
            'student' => $student,
            'choices' => $choices,
            'results' => collect($d['combinations'])->keyBy('combination_id'),
            'combinations' => $canManage ? Combination::query()->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'sources' => ScoreSource::cases(),
            'canManage' => $canManage,
            'max' => (int) config('grading.goals.max_combinations'),
        ]);
    }

    public function store(SaveCombinationRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();

        $this->choices->save(
            $request->user(),
            $student,
            (int) $data['combination_id'],
            ScoreSource::from($data['score_source']),
        );

        return $this->back($student, 'Đã lưu tổ hợp.');
    }

    public function destroy(Request $request, Student $student, StudentCombination $choice): RedirectResponse
    {
        abort_unless($choice->student_id === $student->id, 404);

        $this->choices->remove($request->user(), $student, $choice);

        return $this->back($student, 'Đã bỏ tổ hợp.');
    }

    private function back(Student $student, string $message): RedirectResponse
    {
        return redirect()->route('student.combinations', $student)->with('status', $message);
    }
}