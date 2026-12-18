<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Homeroom\ConductRatingService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GVCN đánh giá rèn luyện cuối học kỳ cho lớp chủ nhiệm. Vai trò do route (EnsureRole), quyền trên từng lớp
 * do can:manageHomeroom,schoolClass; ConductRatingService kiểm lại quyền, khóa điểm và cờ chốt khi ghi.
 * Lỗi nghiệp vụ (ValidationException, khóa "conduct") tự quay lại trang kèm thông báo.
 */
final class TeacherHomeroomConductController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly ConductRatingService $conduct,
    ) {}

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $rows = $this->conduct->forClass($schoolClass, $semester);
        $published = $rows !== [] && collect($rows)->every(
            fn (array $row): bool => $row['rating'] !== null && $row['rating']->isPublished(),
        );
        $rated = collect($rows)->filter(fn (array $row): bool => $row['rating'] !== null)->count();

        $counts = [];
        foreach (\App\Enums\ConductLevel::cases() as $level) {
            $counts[$level->value] = collect($rows)
                ->filter(fn (array $row): bool => $row['rating']?->level === $level)
                ->count();
        }

        return view('teacher.homeroom.conduct', [
            'class' => $schoolClass,
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $rows,
            'years' => $this->conduct->yearLevels($schoolClass, $semesters),
            'locked' => $semester->isLocked(),
            'published' => $published,
            'editable' => ! $semester->isLocked() && ! $published,
            'rated' => $rated,
            'counts' => $counts,
        ]);
    }

    public function store(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $semester = $this->semesterFromInput($request, $schoolClass);

        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.level' => ['nullable', 'string', 'max:20'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ], [], ['items' => 'Danh sách đánh giá']);

        $count = $this->conduct->save($request->user(), $schoolClass, $semester, $data['items'] ?? []);

        return $this->back($schoolClass, $semester, 'Đã lưu đánh giá rèn luyện: '.$count.' học sinh.');
    }

    public function publish(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $semester = $this->semesterFromInput($request, $schoolClass);
        $count = $this->conduct->publish($request->user(), $schoolClass, $semester);

        return $this->back($schoolClass, $semester, 'Đã chốt đánh giá rèn luyện cho '.$count.' học sinh. Học sinh và phụ huynh đã xem được.');
    }

    public function unpublish(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $semester = $this->semesterFromInput($request, $schoolClass);
        $count = $this->conduct->unpublish($request->user(), $schoolClass, $semester);

        return $this->back($schoolClass, $semester, 'Đã bỏ chốt đánh giá của '.$count.' học sinh, có thể sửa lại.');
    }

    private function back(SchoolClass $class, Semester $semester, string $message): RedirectResponse
    {
        return redirect()
            ->route('teacher.homeroom.conduct', ['schoolClass' => $class, 'semester' => $semester->id])
            ->with('status', $message);
    }

    /** Học kỳ gửi lên phải thuộc năm học của lớp, nếu không thì 404. */
    private function semesterFromInput(Request $request, SchoolClass $class): Semester
    {
        $id = $request->integer('semester');
        $semester = $this->semestersOf($request, $class)->firstWhere('id', $id);

        abort_if($semester === null, 404);

        return $semester;
    }

    private function semestersOf(Request $request, SchoolClass $class)
    {
        return $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
    }
}
