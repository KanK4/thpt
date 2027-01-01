<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeachersRequest;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Accounts\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Danh sách và thêm giáo viên của quản trị trường. Controller mỏng: nghiệp vụ ở AccountService. */
final class TeacherController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;
        $q = trim((string) $request->query('q', ''));

        $teachers = Teacher::query()
            ->where('school_id', $schoolId)
            ->with(['user', 'subject'])
            ->withCount('teachingAssignments')
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('teacher_code', 'like', $like));
            })
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        $total = Teacher::query()->where('school_id', $schoolId)->count();
        $active = Teacher::query()->where('school_id', $schoolId)->whereHas('user', fn ($u) => $u->where('is_active', true))->count();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'subjects' => Subject::query()->where('school_id', $schoolId)->orderBy('name')->get(),
            'q' => $q,
            'total' => $total,
            'active' => $active,
            'paused' => $total - $active,
        ]);
    }

    public function edit(Request $request, Teacher $teacher): View
    {
        abort_unless($teacher->school_id === $request->user()->school_id, 404);

        return view('admin.teachers.edit', [
            'teacher' => $teacher->load('user')->loadCount('teachingAssignments'),
            'subjects' => Subject::query()->where('school_id', $teacher->school_id)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTeachersRequest $request): RedirectResponse
    {
        $credentials = $this->accounts->createTeachers($request->user(), $request->user()->school, $request->validated('teachers'));

        return redirect()->route('admin.teachers.index')
            ->with('status', 'Đã thêm '.count($credentials).' giáo viên.')
            ->with('credentials', $credentials);
    }

    public function resetPassword(Request $request, Teacher $teacher): RedirectResponse
    {
        $user = $this->accountOf($request, $teacher);

        return back()
            ->with('status', 'Đã cấp lại mật khẩu cho '.$teacher->full_name.'.')
            ->with('credentials', [$this->accounts->resetPassword($request->user(), $user)]);
    }

    /** Sửa họ tên và số điện thoại; mã giáo viên giữ nguyên vì gắn với tên đăng nhập. */
    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        abort_unless($teacher->school_id === $request->user()->school_id, 404);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:Nam,Nữ'],
            'address' => ['nullable', 'string', 'max:255'],
            'subject_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('subjects', 'id')->where('school_id', $teacher->school_id)],
        ], ['full_name.required' => 'Hãy nhập họ tên.']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $teacher, $data) {
            $teacher->update($data);
            $teacher->user?->forceFill(['full_name' => $data['full_name']])->save();
            \App\Models\ActivityLog::query()->create([
                'school_id' => $teacher->school_id, 'user_id' => $request->user()->id,
                'action' => \App\Enums\ActivityAction::TeacherUpdated->value, 'subject_type' => 'teacher',
                'subject_id' => $teacher->id, 'ip_address' => $request->ip(), 'details' => ['code' => $teacher->teacher_code],
            ]);
        });

        return back()->with('status', 'Đã lưu thông tin giáo viên '.$teacher->full_name.'.');
    }

    public function toggle(Request $request, Teacher $teacher): RedirectResponse
    {
        $user = $this->accountOf($request, $teacher);
        $active = ! $user->is_active;
        $this->accounts->setActive($request->user(), $user, $active);

        $response = back()->with('status', ($active ? 'Đã mở lại tài khoản của ' : 'Đã tạm khóa tài khoản của ').$teacher->full_name.'.');
        $duties = $active ? [] : $this->openDuties($teacher);

        return $duties === [] ? $response : $response->withErrors(['duties' => 'Cần phân công lại: '.implode('; ', $duties).'.']);
    }

    /** @return list<string> việc còn đang giao cho giáo viên: dạy thay sắp tới, chủ nhiệm, lớp bộ môn */
    private function openDuties(Teacher $teacher): array
    {
        $duties = \App\Models\TimetableChange::query()->where('new_teacher_id', $teacher->id)->where('type', 'substitute')
            ->whereDate('change_date', '>=', today())->with(['entry.schoolClass', 'entry.period'])->orderBy('change_date')->get()
            ->map(fn ($c): string => 'dạy thay '.$c->entry->schoolClass?->name.' tiết '.$c->entry->period?->number.' ngày '.$c->change_date->format('d/m'))
            ->all();
        $current = fn ($q) => $q->where('is_current', true);

        foreach (\App\Models\SchoolClass::query()->where('homeroom_teacher_id', $teacher->id)->whereHas('academicYear', $current)->pluck('name') as $name) {
            $duties[] = 'chủ nhiệm lớp '.$name;
        }

        $count = $teacher->teachingAssignments()->whereHas('schoolClass.academicYear', $current)->count();
        if ($count > 0) {
            $duties[] = $count.' lớp-môn đang dạy';
        }

        return $duties;
    }

    private function accountOf(Request $request, Teacher $teacher): \App\Models\User
    {
        abort_unless($teacher->school_id === $request->user()->school_id && $teacher->user !== null, 404);

        return $teacher->user;
    }
}
