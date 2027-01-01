<?php

namespace App\Http\Controllers\Admin;

use App\Models\Student;
use App\Services\Announcements\FamilyNotice;
use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Services\Attendance\LeaveRequestService;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Lớp và phân công giảng dạy của năm học hiện tại. */
final class ClassController extends Controller
{
    public function index(Request $request): View
    {
        [$school, $year] = $this->context($request);
        $classes = $year === null ? collect() : SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $year->id)
            ->with('homeroomTeacher:id,full_name')
            ->withCount(['classStudents as size' => fn ($q) => $q->whereNull('left_at')])
            ->orderBy('grade_level')->orderBy('name')->get();
        $class = $classes->firstWhere('id', $request->integer('lop')) ?? $classes->first();

        return view('admin.classes.index', [
            'year' => $year,
            'classes' => $classes,
            'class' => $class,
            // Giáo viên bị tạm khóa chỉ còn hiện nếu lớp này đang giao cho họ (để form không tự bỏ mất).
            'teachers' => Teacher::query()->where('school_id', $school->id)->with('user:id,is_active')->orderBy('full_name')->get()
                ->filter(fn (Teacher $t): bool => $t->user?->is_active !== false
                    || ($class !== null && ($class->homeroom_teacher_id === $t->id || $class->teachingAssignments()->where('teacher_id', $t->id)->exists())))
                ->values(),
            'subjects' => Subject::query()->where('school_id', $school->id)->orderBy('name')->get(),
            // Môn của giáo viên: môn ghi trong hồ sơ, cộng các môn đã được phân công.
            'taught' => TeachingAssignment::query()->where('school_id', $school->id)->get(['teacher_id', 'subject_id'])
                ->toBase()->map(fn ($a): array => ['teacher_id' => $a->teacher_id, 'subject_id' => $a->subject_id])
                ->concat(Teacher::query()->where('school_id', $school->id)->whereNotNull('subject_id')->get(['id', 'subject_id'])
                    ->toBase()->map(fn ($t): array => ['teacher_id' => $t->id, 'subject_id' => $t->subject_id]))
                ->groupBy('teacher_id')->map(fn ($rows) => $rows->pluck('subject_id')->unique()->all()),
            'assigned' => $class ? $class->teachingAssignments()->pluck('teacher_id', 'subject_id') : collect(),
            'students' => $class
                ? $class->classStudents()->whereNull('left_at')->with('student:id,student_code,full_name')->get()->sortBy('student.student_code')
                : collect(),
            'targets' => $class ? $classes->where('grade_level', $class->grade_level)->where('id', '!=', $class->id) : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$school, $year] = $this->context($request);
        abort_if($year === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('classes', 'name')->where('academic_year_id', $year->id)],
            'grade_level' => ['required', 'integer', 'between:10,12'],
        ], ['name.unique' => 'Năm học này đã có lớp trùng tên.']);

        $class = SchoolClass::query()->create($data + ['school_id' => $school->id, 'academic_year_id' => $year->id]);
        $this->log($request, $class, ['created' => $class->name]);

        return $this->back($class, 'Đã tạo lớp '.$class->name.'.');
    }

    public function homeroom(Request $request, int $class): RedirectResponse
    {
        $class = $this->find($request, $class);
        $id = $request->validate(['teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('school_id', $class->school_id)]])['teacher_id'] ?? null;

        $other = $id ? SchoolClass::query()->where('academic_year_id', $class->academic_year_id)->where('homeroom_teacher_id', $id)->where('id', '!=', $class->id)->first() : null;
        if ($other !== null) {
            throw ValidationException::withMessages(['teacher_id' => 'Giáo viên này đang chủ nhiệm lớp '.$other->name.'.']);
        }

        if ($id && (int) $id !== (int) $class->homeroom_teacher_id) {
            $this->assertNotLocked((int) $id, 'teacher_id');
        }
        $changed = (int) $id !== (int) $class->homeroom_teacher_id;
        $class->update(['homeroom_teacher_id' => $id]);
        if ($changed) {
            $pending = \App\Models\LeaveRequest::query()->where('class_id', $class->id)->where('status', 'pending')->count();
            app(LeaveRequestService::class)->notifyPending($request->user(), $class, $pending);
        }
        $this->log($request, $class, ['homeroom_teacher_id' => $id]);

        return $this->back($class, 'Đã lưu giáo viên chủ nhiệm.');
    }

    public function assignments(Request $request, int $class): RedirectResponse
    {
        $class = $this->find($request, $class);
        $data = $request->validate([
            'teachers' => ['required', 'array'],
            'teachers.*' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('school_id', $class->school_id)],
        ])['teachers'];
        $subjects = Subject::query()->where('school_id', $class->school_id)->get();

        DB::transaction(function () use ($request, $class, $data, $subjects): void {
            foreach ($subjects as $subject) {
                if (! array_key_exists($subject->id, $data)) {
                    continue;
                }
                $teacherId = $data[$subject->id] ? (int) $data[$subject->id] : null;
                $key = ['class_id' => $class->id, 'subject_id' => $subject->id];
                $current = TeachingAssignment::query()->where($key)->first();
                if ($current?->teacher_id === $teacherId) {
                    continue;
                }
                $entries = TimetableEntry::query()->where($key)->get();

                if ($teacherId === null) {
                    if ($entries->isNotEmpty()) {
                        throw ValidationException::withMessages(['teachers' => $subject->name.' đang có tiết trong thời khóa biểu. Hãy bỏ các tiết đó trước khi bỏ phân công.']);
                    }
                    $current?->delete();

                    continue;
                }

                $this->assertNotLocked($teacherId, 'teachers');

                // Đổi giáo viên thì tiết đã xếp đổi theo, nên giáo viên mới không được bận ở các tiết đó.
                foreach ($entries as $e) {
                    $busy = TimetableEntry::query()->where('teacher_id', $teacherId)->where('class_id', '!=', $class->id)
                        ->where('semester_id', $e->semester_id)->where('day_of_week', $e->day_of_week)->where('period_id', $e->period_id)->exists();
                    $busy = $busy || app(\App\Services\Timetable\TimetableChangeService::class)
                        ->clash($e->semester_id, $e->day_of_week, $e->period_id, $teacherId, null, [$class->id]) !== null;
                    if ($busy) {
                        throw ValidationException::withMessages(['teachers' => 'Giáo viên mới của môn '.$subject->name.' bị trùng tiết với lớp khác.']);
                    }
                }
                // Giống xếp tay từng tiết: đổi giáo viên thì hủy dạy thay đã báo. Gọi trước khi đổi để báo đúng giáo viên cũ.
                $changes = app(\App\Services\Timetable\TimetableChangeService::class);
                $changes->cancel($request->user(), $changes->upcoming($entries->pluck('id')->all()));

                TeachingAssignment::query()->updateOrCreate($key, ['school_id' => $class->school_id, 'teacher_id' => $teacherId]);
                TimetableEntry::query()->where($key)->update(['teacher_id' => $teacherId]);
            }
        });
        $this->log($request, $class, ['assignments' => true]);

        return $this->back($class, 'Đã lưu phân công giảng dạy.');
    }

    public function rename(Request $request, int $class): RedirectResponse
    {
        $class = $this->find($request, $class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('classes', 'name')->where('academic_year_id', $class->academic_year_id)->ignore($class->id)],
        ], ['name.unique' => 'Năm học này đã có lớp trùng tên.']);
        $old = $class->name;
        $class->update($data);
        $this->log($request, $class, ['renamed_from' => $old, 'to' => $class->name]);

        return $this->back($class, 'Đã đổi tên lớp thành '.$class->name.'.');
    }

    /** Chỉ xóa lớp chưa có dữ liệu, vì CSDL sẽ xóa dây chuyền mọi thứ gắn với lớp. */
    public function destroy(Request $request, int $class): RedirectResponse
    {
        $class = $this->find($request, $class);
        $tables = ['class_students', 'teaching_assignments', 'timetable_entries', 'homeworks', 'attendance_days', 'attendances', 'period_attendance_sessions', 'period_attendances'];
        foreach ($tables as $table) {
            if (\Illuminate\Support\Facades\DB::table($table)->where('class_id', $class->id)->exists()) {
                return back()->withErrors(['class' => 'Lớp đã có học sinh, phân công hoặc dữ liệu khác nên không xóa được.']);
            }
        }
        $this->log($request, $class, ['deleted' => $class->name]);
        $class->delete();

        return redirect()->route('admin.classes.index')->with('status', 'Đã xóa lớp '.$class->name.'.');
    }

    public function transfer(Request $request, int $class): RedirectResponse
    {
        $class = $this->find($request, $class);
        $data = $request->validate([
            'students' => ['required', 'array'],
            'students.*' => ['integer'],
            'to' => ['required', 'integer'],
        ], ['students.required' => 'Hãy chọn ít nhất một học sinh.']);
        $target = SchoolClass::query()->where('school_id', $class->school_id)->where('academic_year_id', $class->academic_year_id)
            ->where('grade_level', $class->grade_level)->where('id', '!=', $class->id)->findOrFail($data['to']);

        $count = DB::transaction(function () use ($request, $class, $target, $data): int {
            $ids = ClassStudent::query()->where('class_id', $class->id)->whereNull('left_at')
                ->whereIn('student_id', $data['students'])->pluck('student_id')->map(fn ($id): int => (int) $id)->all();
            ClassStudent::query()->where('class_id', $class->id)->whereIn('student_id', $ids)->update(['class_id' => $target->id]);
            app(LeaveRequestService::class)->moveToClass($request->user(), $ids, $target);

            foreach (Student::query()->whereIn('id', $ids)->get() as $student) {
                FamilyNotice::send($student, $request->user()->id, $target->id, "Chuyển lớp: sang {$target->name}",
                    "Học sinh {$student->full_name} được chuyển từ lớp {$class->name} sang lớp {$target->name}. Thời khóa biểu và giáo viên theo lớp mới.");
            }

            return count($ids);
        });
        $this->log($request, $class, ['to' => $target->name, 'students' => $data['students']]);

        return $this->back($class, "Đã chuyển {$count} học sinh sang lớp {$target->name}.");
    }

    private function assertNotLocked(int $teacherId, string $field): void
    {
        if (Teacher::query()->whereKey($teacherId)->whereHas('user', fn ($u) => $u->where('is_active', false))->exists()) {
            throw ValidationException::withMessages([$field => 'Tài khoản giáo viên này đang bị tạm khóa.']);
        }
    }

    private function context(Request $request): array
    {
        $school = $request->user()->school;
        Gate::authorize('manageClasses', $school);

        return [$school, AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first()];
    }

    private function find(Request $request, int $id): SchoolClass
    {
        [$school, $year] = $this->context($request);

        return SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $year?->id)->findOrFail($id);
    }

    private function back(SchoolClass $class, string $status): RedirectResponse
    {
        return redirect()->route('admin.classes.index', ['lop' => $class->id])->with('status', $status);
    }

    private function log(Request $request, SchoolClass $class, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $class->school_id,
            'user_id' => $request->user()->id,
            'action' => ActivityAction::ClassChanged->value,
            'subject_type' => 'class',
            'subject_id' => $class->id,
            'details' => $details,
        ]);
    }
}
