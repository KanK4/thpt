<?php

namespace App\Http\Controllers;

use App\Enums\HomeworkKind;
use App\Http\Requests\Homework\SaveHomeworkNoticeRequest;
use App\Models\Homework;
use App\Models\Period;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Homework\HomeworkNoticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Trang "Báo lịch cho lớp" của giáo viên. Controller mỏng: vai trò do route (EnsureRole),
 * quyền tạo, sửa, xóa do HomeworkNoticeService kiểm bằng HomeworkPolicy.
 */
final class TeacherHomeworkNoticeController extends Controller
{
    public function __construct(private readonly HomeworkNoticeService $notices) {}

    /** Form báo lịch mới và danh sách mục của các lớp, môn mình đang dạy (ngày mới nhất trước). */
    public function index(Request $request): View
    {
        $teacher = $this->teacher($request);

        $homeworks = Homework::query()
            ->whereExists(fn ($query) => $query->from('teaching_assignments as ta')
                ->whereColumn('ta.class_id', 'homeworks.class_id')
                ->whereColumn('ta.subject_id', 'homeworks.subject_id')
                ->where('ta.teacher_id', $teacher->id))
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject', 'period'])
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->get();

        return view('teacher.homework.index', [
            'teacher' => $teacher,
            'assignments' => $this->assignments($teacher),
            'periods' => $this->periods($request),
            'homeworks' => $homeworks,
        ]);
    }

    public function store(SaveHomeworkNoticeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $assignment = TeachingAssignment::query()
            ->with(['schoolClass', 'subject'])
            ->findOrFail((int) $data['assignment_id']);

        $this->notices->create(
            $request->user(),
            $assignment,
            HomeworkKind::from($data['kind']),
            (string) $data['content'],
            Carbon::createFromFormat('!Y-m-d', $data['date']),
            isset($data['period']) ? (int) $data['period'] : null,
            $data['note'] ?? null,
        );

        return redirect()
            ->route('teacher.homework.index')
            ->with('status', 'Đã báo lịch cho lớp '.$assignment->schoolClass->name.', môn '.$assignment->subject->name.'.');
    }

    public function edit(Request $request, Homework $homework): View
    {
        abort_unless($request->user()->can('update', $homework), 403);

        return view('teacher.homework.edit', [
            'homework' => $homework->loadMissing(['schoolClass', 'subject', 'period']),
            'periods' => $this->periods($request),
        ]);
    }

    public function update(SaveHomeworkNoticeRequest $request, Homework $homework): RedirectResponse
    {
        $data = $request->validated();

        $this->notices->update(
            $request->user(),
            $homework,
            HomeworkKind::from($data['kind']),
            (string) $data['content'],
            Carbon::createFromFormat('!Y-m-d', $data['date']),
            isset($data['period']) ? (int) $data['period'] : null,
            $data['note'] ?? null,
        );

        return redirect()->route('teacher.homework.index')->with('status', 'Đã cập nhật báo lịch.');
    }

    public function destroy(Request $request, Homework $homework): RedirectResponse
    {
        $this->notices->delete($request->user(), $homework);

        return redirect()->route('teacher.homework.index')->with('status', 'Đã xóa báo lịch.');
    }

    private function teacher(Request $request): Teacher
    {
        $teacher = $request->user()->teacher;

        abort_if($teacher === null, 403);

        return $teacher;
    }

    /** Phân công của giáo viên trong năm học hiện tại, xếp theo lớp rồi môn. */
    private function assignments(Teacher $teacher): Collection
    {
        return $teacher->teachingAssignments()
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject'])
            ->get()
            ->sortBy(fn (TeachingAssignment $item): string => $item->schoolClass->name.'|'.$item->subject->name)
            ->values();
    }

    private function periods(Request $request): Collection
    {
        return Period::query()
            ->where('school_id', $request->user()->school_id)
            ->orderBy('number')
            ->get();
    }
}