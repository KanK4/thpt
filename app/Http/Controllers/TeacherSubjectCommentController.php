<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Services\Ai\AiSettings;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\SubjectCommentService;
use App\Services\Subject\SubjectCommentSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Giáo viên bộ môn viết nhận xét môn học cho lớp mình dạy. Vai trò do route (EnsureRole), quyền trên phân công do
 * can:view,assignment; SubjectCommentService kiểm lại khi lưu. AI chỉ GỢI Ý (điền vào ô, chưa lưu):
 * giáo viên đọc, sửa rồi bấm "Lưu nhận xét" mới ghi. Lỗi nghiệp vụ (ValidationException, khóa "comment") tự quay lại trang.
 */
final class TeacherSubjectCommentController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly SubjectCommentService $comments,
        private readonly SubjectCommentSuggestionService $suggestions,
        private readonly AiSettings $ai,
    ) {}

    public function show(Request $request, TeachingAssignment $assignment): View
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $semesters = $this->semestersOf($request, $assignment);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $aiEnabled = $this->ai->isEnabled($assignment->schoolClass->school_id);
        $editable = ! $semester->isLocked();
        $eligible = $aiEnabled && $editable ? $this->suggestions->eligibleStudentIds($assignment, $semester) : [];
        $rows = $this->comments->forAssignment($assignment, $semester);

        return view('teacher.subject.comments', [
            'assignment' => $assignment,
            'class' => $assignment->schoolClass,
            'subject' => $assignment->subject,
            'semesters' => $semesters,
            'semester' => $semester,
            'rows' => $rows,
            'written' => count(array_filter($rows, fn (array $row): bool => $row['comment'] !== null)),
            'editable' => $editable,
            'aiEnabled' => $aiEnabled,
            'eligible' => array_flip($eligible),
            'maxPerCall' => SubjectCommentSuggestionService::MAX_PER_CALL,
            'maxLength' => SubjectCommentService::MAX_LENGTH,
        ]);
    }

    public function store(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        $assignment->loadMissing(['schoolClass', 'subject']);
        $semester = $this->semesterFromInput($request, $assignment);

        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'string', 'max:5000'],
        ], [], ['items' => 'Danh sách nhận xét']);

        $count = $this->comments->save($request->user(), $assignment, $semester, $data['items'] ?? []);

        return $this->back($assignment, $semester, 'Đã lưu nhận xét môn: '.$count.' học sinh.');
    }

    /**
     * Xin AI gợi ý cho một em (nút "Gợi ý" của em đó, ghi đè ô) hoặc cho tối đa MAX_PER_CALL em còn trống và có dữ liệu công bố.
     * Gợi ý được trộn vào dữ liệu form đang nhập (withInput) và KHÔNG lưu.
     */
    public function suggest(Request $request, TeachingAssignment $assignment): RedirectResponse
    {
        @set_time_limit(120);

        $assignment->loadMissing(['schoolClass', 'subject']);
        $semester = $this->semesterFromInput($request, $assignment);

        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'string', 'max:5000'],
            'only' => ['nullable', 'integer'],
        ], [], ['items' => 'Danh sách nhận xét']);

        $items = $data['items'] ?? [];

        if (isset($data['only'])) {
            $ids = [(int) $data['only']];
        } else {
            $eligible = array_flip($this->suggestions->eligibleStudentIds($assignment, $semester));
            $ids = [];

            foreach ($this->comments->forAssignment($assignment, $semester) as $row) {
                $id = (int) $row['student']->id;
                $text = $items[$id] ?? null;

                if (isset($eligible[$id]) && (! is_string($text) || trim($text) === '')) {
                    $ids[] = $id;
                }

                if (count($ids) >= SubjectCommentSuggestionService::MAX_PER_CALL) {
                    break;
                }
            }
        }

        if ($ids === []) {
            return $this->back($assignment, $semester, 'Không còn học sinh nào cần gợi ý (còn trống và đã có kết quả công bố ở môn này).', $items);
        }

        $result = $this->suggestions->suggest($request->user(), $assignment, $semester, $ids);

        if ($result === []) {
            return $this->back($assignment, $semester, 'Em này chưa có kết quả đã công bố ở môn này nên chưa gợi ý được.', $items);
        }

        foreach ($result as $studentId => $text) {
            $items[$studentId] = $text;
        }

        return $this->back(
            $assignment,
            $semester,
            'AI đã gợi ý '.count($result).' nhận xét (chưa lưu). Hãy đọc, sửa rồi bấm "Lưu nhận xét".',
            $items,
        )->with('suggested', array_keys($result));
    }

    /** @param array<int|string, mixed>|null $items nếu có thì giữ lại nội dung đang nhập trong form */
    private function back(TeachingAssignment $assignment, Semester $semester, string $message, ?array $items = null): RedirectResponse
    {
        $redirect = redirect()
            ->route('teacher.subject.comments', ['assignment' => $assignment, 'semester' => $semester->id])
            ->with('status', $message);

        return $items === null ? $redirect : $redirect->withInput(['items' => $items]);
    }

    /** Học kỳ gửi lên phải thuộc năm học của lớp, nếu không thì 404. */
    private function semesterFromInput(Request $request, TeachingAssignment $assignment): Semester
    {
        $semester = $this->semestersOf($request, $assignment)->firstWhere('id', $request->integer('semester'));

        abort_if($semester === null, 404);

        return $semester;
    }

    private function semestersOf(Request $request, TeachingAssignment $assignment)
    {
        return $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $assignment->schoolClass->academic_year_id)
            ->sortBy('number')
            ->values();
    }
}
