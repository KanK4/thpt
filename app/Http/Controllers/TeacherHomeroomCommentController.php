<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Ai\AiSettings;
use App\Services\Homeroom\CommentSuggestionService;
use App\Services\Homeroom\HomeroomClassService;
use App\Services\Homeroom\HomeroomCommentService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GVCN viết nhận xét học bạ chung cho lớp chủ nhiệm. Vai trò do route (EnsureRole), quyền trên từng lớp do
 * can:manageHomeroom,schoolClass; HomeroomCommentService kiểm lại khi lưu. AI chỉ GỢI Ý (điền vào ô, chưa lưu):
 * giáo viên đọc, sửa rồi bấm "Lưu nhận xét" mới ghi. Lỗi nghiệp vụ (ValidationException, khóa "comment") tự quay lại trang.
 */
final class TeacherHomeroomCommentController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly HomeroomCommentService $comments,
        private readonly CommentSuggestionService $suggestions,
        private readonly HomeroomClassService $homeroom,
        private readonly AiSettings $ai,
    ) {}

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $aiEnabled = $this->ai->isEnabled($schoolClass->school_id);
        $editable = ! $semester->isLocked();
        $eligible = $aiEnabled && $editable ? $this->suggestions->eligibleStudentIds($schoolClass, $semester) : [];
        $rows = $this->comments->forClass($schoolClass, $semester);

        return view('teacher.homeroom.comments', [
            'class' => $schoolClass,
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $rows,
            'written' => count(array_filter($rows, fn (array $row): bool => $row['comment'] !== null)),
            'editable' => $editable,
            'aiEnabled' => $aiEnabled,
            'eligible' => array_flip($eligible),
            'maxPerCall' => CommentSuggestionService::MAX_PER_CALL,
            'maxLength' => HomeroomCommentService::MAX_LENGTH,
        ]);
    }

    public function store(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $semester = $this->semesterFromInput($request, $schoolClass);

        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'string', 'max:5000'],
        ], [], ['items' => 'Danh sách nhận xét']);

        $count = $this->comments->save($request->user(), $schoolClass, $semester, $data['items'] ?? []);

        return $this->back($schoolClass, $semester, 'Đã lưu nhận xét học bạ: '.$count.' học sinh.');
    }

    /**
     * Xin AI gợi ý cho một em (nút "Gợi ý" của em đó, ghi đè ô) hoặc cho tối đa MAX_PER_CALL em còn trống và có điểm công bố.
     * Gợi ý được trộn vào dữ liệu form đang nhập (withInput) và KHÔNG lưu.
     */
    public function suggest(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        @set_time_limit(120);

        $semester = $this->semesterFromInput($request, $schoolClass);

        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'string', 'max:5000'],
            'only' => ['nullable', 'integer'],
        ], [], ['items' => 'Danh sách nhận xét']);

        $items = $data['items'] ?? [];

        if (isset($data['only'])) {
            $ids = [(int) $data['only']];
        } else {
            $eligible = array_flip($this->suggestions->eligibleStudentIds($schoolClass, $semester));
            $ids = [];

            foreach ($this->homeroom->studentsOf($schoolClass) as $student) {
                $text = $items[$student->id] ?? null;

                if (isset($eligible[$student->id]) && (! is_string($text) || trim($text) === '')) {
                    $ids[] = (int) $student->id;
                }

                if (count($ids) >= CommentSuggestionService::MAX_PER_CALL) {
                    break;
                }
            }
        }

        if ($ids === []) {
            return $this->back($schoolClass, $semester, 'Không còn học sinh nào cần gợi ý (còn trống và đã có điểm công bố).', $items);
        }

        $result = $this->suggestions->suggest($request->user(), $schoolClass, $semester, $ids);

        if ($result === []) {
            return $this->back($schoolClass, $semester, 'Em này chưa có điểm đã công bố nên chưa gợi ý được.', $items);
        }

        foreach ($result as $studentId => $text) {
            $items[$studentId] = $text;
        }

        return $this->back(
            $schoolClass,
            $semester,
            'AI đã gợi ý '.count($result).' nhận xét (chưa lưu). Hãy đọc, sửa rồi bấm "Lưu nhận xét".',
            $items,
        )->with('suggested', array_keys($result));
    }

    /** @param array<int|string, mixed>|null $items nếu có thì giữ lại nội dung đang nhập trong form */
    private function back(SchoolClass $class, Semester $semester, string $message, ?array $items = null): RedirectResponse
    {
        $redirect = redirect()
            ->route('teacher.homeroom.comments', ['schoolClass' => $class, 'semester' => $semester->id])
            ->with('status', $message);

        return $items === null ? $redirect : $redirect->withInput(['items' => $items]);
    }

    /** Học kỳ gửi lên phải thuộc năm học của lớp, nếu không thì 404. */
    private function semesterFromInput(Request $request, SchoolClass $class): Semester
    {
        $semester = $this->semestersOf($request, $class)->firstWhere('id', $request->integer('semester'));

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
