<?php

namespace App\Http\Controllers;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Http\Requests\Scores\PublishScoresRequest;
use App\Http\Requests\Scores\SaveScoreRequest;
use App\Http\Requests\Scores\UnpublishScoreRequest;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Services\Scores\ScoreEntryService;
use App\Services\Scores\ScorePublishService;
use App\Services\Scores\ScoreSheetService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
- Trang nhập điểm của giáo viên. Controller mỏng: quyền mở trang do route kiểm
- (EnsureRole + can:view,assignment), quyền từng ô điểm do ScoreEntryService kiểm bằng ScorePolicy,
- quyền công bố và thu hồi công bố do ScorePublishService kiểm bằng ScorePolicy.
- Môn học luôn lấy từ phân công trên URL, học kỳ chỉ nhận trong danh sách của SemesterResolver.
 */
final class TeacherScoreController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly ScoreSheetService $sheets,
        private readonly ScoreEntryService $entries,
        private readonly ScorePublishService $publisher,
    ) {}

    /** Danh sách lớp và môn giáo viên được phân công trong năm học hiện tại. */
    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher;

        abort_if($teacher === null, 403);

        $assignments = $teacher->teachingAssignments()
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject'])
            ->get()
            ->sortBy(fn (TeachingAssignment $item): string => $item->schoolClass->name.'|'.$item->subject->name)
            ->values();

        return view('teacher.scores.index', [
            'teacher' => $teacher,
            'assignments' => $assignments,
        ]);
    }

    /** Bảng nhập điểm của một phân công trong một học kỳ (mặc định do SemesterResolver chọn). */
    public function show(Request $request, TeachingAssignment $assignment): View
    {
        $semesters = $this->semesters->forSchool($request->user()->school_id);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        return view('teacher.scores.sheet', [
            'sheet' => $this->sheets->build($assignment->loadMissing(['schoolClass', 'subject']), $semester),
            'semesters' => $semesters,
        ]);
    }

    /** Lưu (tạo hoặc sửa) một ô điểm nháp. Gửi kèm Accept: application/json thì trả JSON, không chuyển trang. */
    public function store(SaveScoreRequest $request, TeachingAssignment $assignment): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        abort_unless((int) $data['subject_id'] === (int) $assignment->subject_id, 404);

        $semester = $this->semesters
            ->forSchool($request->user()->school_id)
            ->firstWhere('id', (int) $data['semester_id']);

        abort_if($semester === null, 404);

        $student = Student::query()->findOrFail((int) $data['student_id']);

        $this->abortUnlessInClass($assignment, $student->id, $semester->academic_year_id);

        $score = $this->entries->save(
            $request->user(),
            $student,
            $assignment->subject,
            $semester,
            ScoreType::from($data['type']),
            (int) $data['seq'],
            (string) $data['value'],
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Đã lưu điểm.',
                'value' => $this->formatValue((string) $score->value),
                'delete_url' => route('teacher.scores.destroy', [$assignment, $score], false),
                'draft_count' => $this->draftCount($assignment, (int) $semester->academic_year_id, (int) $semester->id),
            ]);
        }

        return $this->backToSheet($assignment, $semester->id, 'Đã lưu điểm.');
    }

    /** Xóa một điểm nháp. Gửi kèm Accept: application/json thì trả JSON, không chuyển trang. */
    public function destroy(Request $request, TeachingAssignment $assignment, Score $score): RedirectResponse|JsonResponse
    {
        abort_unless((int) $score->subject_id === (int) $assignment->subject_id, 404);

        $semesterId = (int) $score->semester_id;
        $yearId = (int) $score->semester->academic_year_id;

        $this->abortUnlessInClass($assignment, $score->student_id, $yearId);

        $this->entries->delete($request->user(), $score);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Đã xóa điểm nháp.',
                'draft_count' => $this->draftCount($assignment, $yearId, $semesterId),
            ]);
        }

        return $this->backToSheet($assignment, $semesterId, 'Đã xóa điểm nháp.');
    }

    /** Công bố mọi điểm nháp của phân công trong một học kỳ. */
    public function publish(PublishScoresRequest $request, TeachingAssignment $assignment): RedirectResponse
    {
        $semester = $this->semesters
            ->forSchool($request->user()->school_id)
            ->firstWhere('id', (int) $request->validated('semester_id'));

        abort_if($semester === null, 404);

        $count = $this->publisher->publishBatch($request->user(), $assignment, $semester);

        return $this->backToSheet(
            $assignment,
            $semester->id,
            $count > 0 ? "Đã công bố {$count} điểm." : 'Không có điểm nháp nào để công bố.',
        );
    }

    /** Trang nhập lý do thu hồi công bố một ô điểm. */
    public function confirmUnpublish(Request $request, TeachingAssignment $assignment, Score $score): View
    {
        $this->abortUnlessScoreInAssignment($assignment, $score);

        abort_unless($request->user()->can('unpublish', $score), 403);

        return view('teacher.scores.unpublish', [
            'assignment' => $assignment->loadMissing(['schoolClass', 'subject']),
            'score' => $score->loadMissing(['student', 'semester']),
        ]);
    }

    /** Thu hồi công bố: điểm đã công bố quay về nháp, bắt buộc có lý do. */
    public function unpublish(UnpublishScoreRequest $request, TeachingAssignment $assignment, Score $score): RedirectResponse
    {
        $this->abortUnlessScoreInAssignment($assignment, $score);

        $this->publisher->unpublish($request->user(), $score, (string) $request->validated('reason'));

        return $this->backToSheet($assignment, (int) $score->semester_id, 'Đã thu hồi công bố, điểm quay về nháp.');
    }

    /** Điểm hiển thị dấu phẩy, bỏ số 0 thừa: "8.00" thành "8", "8.50" thành "8,5". */
    private function formatValue(string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',');
    }

    /** Số điểm nháp của phân công trong một học kỳ (chỉ học sinh của lớp). */
    private function draftCount(TeachingAssignment $assignment, int $academicYearId, int $semesterId): int
    {
        return Score::query()
            ->where('subject_id', $assignment->subject_id)
            ->where('semester_id', $semesterId)
            ->where('status', ScoreStatus::Draft->value)
            ->whereIn('student_id', ClassStudent::query()
                ->where('class_id', $assignment->class_id)
                ->where('academic_year_id', $academicYearId)
                ->whereNull('left_at')
                ->select('student_id'))
            ->count();
    }

    /** Điểm phải đúng môn của phân công và của học sinh trong lớp; nếu không coi như không tồn tại. */
    private function abortUnlessScoreInAssignment(TeachingAssignment $assignment, Score $score): void
    {
        abort_unless((int) $score->subject_id === (int) $assignment->subject_id, 404);

        $this->abortUnlessInClass($assignment, $score->student_id, $score->semester->academic_year_id);
    }

    /** Học sinh phải thuộc đúng lớp của phân công trong năm học của học kỳ; nếu không coi như không tồn tại. */
    private function abortUnlessInClass(TeachingAssignment $assignment, int $studentId, int $academicYearId): void
    {
        $inClass = ClassStudent::query()
            ->where('class_id', $assignment->class_id)
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->whereNull('left_at')
            ->exists();

        abort_unless($inClass, 404);
    }

    private function backToSheet(TeachingAssignment $assignment, int $semesterId, string $message): RedirectResponse
    {
        return redirect()
            ->route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $semesterId])
            ->with('status', $message);
    }
}