<?php

namespace App\Http\Controllers;

use App\Enums\AnnouncementType;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Services\Announcements\AnnouncementService;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Học sinh nhắn GVCN; phụ huynh nhắn GVCN hoặc giáo viên bộ môn của con. Tin đến trang Thông báo của giáo viên. */
final class GuardianMessageController extends Controller
{
    public function index(Request $request, Student $student, DashboardService $dashboard): View
    {
        return view('student.messages', [
            'd' => $dashboard->build($student),
            'student' => $student,
            'teachers' => $this->teachers($student, $this->isStudent($request)),
            'isStudent' => $this->isStudent($request),
            'sent' => Announcement::query()
                ->where('created_by', $request->user()->id)
                ->where('title', $this->title($request, $student))
                ->with('recipients.user:id,full_name')
                ->latest('id')->limit(20)->get(),
            'replies' => Announcement::query()
                ->where('title', TeacherReplyController::FROM_TEACHER."{$student->full_name} ({$student->student_code})")
                ->whereHas('recipients', fn ($q) => $q->where('user_id', $request->user()->id))
                ->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request, Student $student, AnnouncementService $announcements): RedirectResponse
    {
        $teachers = $this->teachers($student, $this->isStudent($request));
        $data = $request->validate([
            'teacher' => ['required', 'integer', Rule::in(array_keys($teachers))],
            'body' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'teacher.*' => 'Hãy chọn giáo viên trong danh sách.',
            'body.*' => 'Nội dung tin nhắn dài từ 5 đến 500 ký tự.',
        ]);

        $announcements->createForUsers(
            $student->school_id,
            $request->user()->id,
            AnnouncementType::General,
            $this->title($request, $student),
            trim($data['body'])."\n— ".$request->user()->full_name,
            null,
            [$teachers[(int) $data['teacher']]['user_id']],
            $student->id,
        );

        return redirect()->route('student.messages', $student)->with('status', 'Đã gửi tin nhắn.');
    }

    private function isStudent(Request $request): bool
    {
        return $request->user()->hasRole(Role::Student);
    }

    private function title(Request $request, Student $student): string
    {
        $prefix = $this->isStudent($request) ? TeacherReplyController::FROM_STUDENT : TeacherReplyController::FROM_GUARDIAN;

        return $prefix."{$student->full_name} ({$student->student_code})";
    }

    /** @return array<int, array{user_id: int, label: string}> khóa là id giáo viên, GVCN đứng đầu */
    private function teachers(Student $student, bool $homeroomOnly): array
    {
        $classId = ClassStudent::query()->where('student_id', $student->id)->whereNull('left_at')
            ->whereHas('academicYear', fn ($y) => $y->where('is_current', true))->value('class_id');
        $class = $classId ? SchoolClass::query()->with('homeroomTeacher')->find($classId) : null;

        if ($class === null) {
            return [];
        }

        $list = [];
        if ($teacher = $class->homeroomTeacher) {
            if ($teacher->user_id) {
                $list[$teacher->id] = ['user_id' => (int) $teacher->user_id, 'label' => $teacher->full_name.' (chủ nhiệm)'];
            }
        }

        if ($homeroomOnly) {
            return $list;
        }

        foreach (TeachingAssignment::query()->where('class_id', $class->id)->with(['teacher', 'subject'])->get() as $a) {
            if ($a->teacher?->user_id && ! isset($list[$a->teacher_id])) {
                $list[$a->teacher_id] = ['user_id' => (int) $a->teacher->user_id, 'label' => $a->teacher->full_name.' ('.$a->subject->name.')'];
            }
        }

        return $list;
    }
}
