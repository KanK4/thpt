<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\Dashboard\DashboardService;
use App\Services\Profile\StudentCohort;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang Cá nhân của mọi vai trò: thông tin tài khoản và form đổi mật khẩu tự nguyện.
 * Chỉ cần đăng nhập (không EnsureRole). Học sinh và phụ huynh dùng layout học sinh nên cần hồ sơ học sinh
 * (học sinh: $user->student, phụ huynh: $user->child); thiếu hồ sơ thì 403.
 * Dữ liệu layout học sinh ($d) lấy từ DashboardService, không tính điểm ở đây.
 */
final class ProfileController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, StudentCohort $cohort): View
    {
        $user = $request->user();

        $student = match ($user->role) {
            Role::Student => $user->student,
            Role::Guardian => $user->child,
            Role::Teacher, Role::Admin => null,
        };

        abort_if($user->hasRole(Role::Student, Role::Guardian) && $student === null, 403);

        $d = $student === null ? null : $dashboard->build($student);

        // Thông tin cá nhân của chính người đăng nhập (phụ huynh: hồ sơ con). Ô chưa nhập hiện dấu gạch.
        $personal = static fn ($person): array => [
            'Ngày sinh' => $person->date_of_birth?->format('d/m/Y') ?: '—',
            'Giới tính' => $person->gender ?: '—',
            'Địa chỉ' => $person->address ?: '—',
        ];

        $details = match ($user->role) {
            Role::Student => ['Mã học sinh' => $student->student_code, 'Lớp' => $d['student']['class'] ?: '—']
                + $personal($student)
                + ['Số điện thoại' => $student->phone ?: '—'],
            Role::Guardian => ['Học sinh' => $student->full_name, 'Mã học sinh' => $student->student_code, 'Lớp' => $d['student']['class'] ?: '—']
                + $personal($student),
            Role::Teacher => $user->teacher === null ? [] : ['Mã giáo viên' => $user->teacher->teacher_code]
                + $personal($user->teacher)
                + ['Số điện thoại' => $user->teacher->phone ?: '—', 'Môn giảng dạy' => $user->teacher->subject?->name
                    ?? ($user->teacher->teachingAssignments()->with('subject')->get()->pluck('subject.name')->unique()->join(', ') ?: '—')],
            Role::Admin => [
                'Đăng nhập gần nhất' => $user->last_login_at?->format('d/m/Y H:i') ?: '—',
                'Ngày tạo tài khoản' => $user->created_at?->format('d/m/Y') ?: '—',
            ],
        };

        // Nhóm thông tin thêm theo vai trò, hiện dưới bảng chính: [tiêu đề => [nhãn => giá trị]].
        $groups = match ($user->role) {
            Role::Student => ['Phụ huynh' => [
                'Họ tên phụ huynh' => $student->parentUser?->full_name ?: '—',
                'Điện thoại phụ huynh' => $student->parent_phone ?: '—',
            ]],
            Role::Teacher => $user->teacher === null ? [] : ['Công tác năm học này' => $this->teaching($user->teacher->id, $user->school_id)],
            Role::Admin => ['Trường học' => [
                'Tên trường' => $user->school?->name ?: '—',
                'Mã trường' => $user->school?->code ?: '—',
                'Năm học hiện tại' => AcademicYear::where('school_id', $user->school_id)->where('is_current', true)->value('name') ?: '—',
            ]],
            Role::Guardian => [],
        };

        // Khóa học chỉ có nghĩa với học sinh và phụ huynh (khóa của con); chưa có lớp thì không hiện dòng này.
        $cohortLabel = $student === null ? null : $cohort->label($student);
        if ($cohortLabel !== null) {
            $details['Khóa học'] = $cohortLabel;
        }

        return view('profile.show', [
            'layout' => match ($user->role) {
                Role::Student, Role::Guardian => 'layouts.student',
                Role::Teacher => 'layouts.teacher',
                Role::Admin => 'layouts.admin',
            },
            'user' => $user,
            'details' => $details,
            'groups' => $groups,
            'student' => $student,
            'd' => $d,
        ]);
    }

    /** Lớp chủ nhiệm và các lớp đang dạy (kèm môn) của giáo viên trong năm học hiện tại. */
    private function teaching(int $teacherId, int $schoolId): array
    {
        $classes = SchoolClass::query()
            ->where('school_id', $schoolId)
            ->whereHas('academicYear', fn ($year) => $year->where('is_current', true));

        $homeroom = (clone $classes)->where('homeroom_teacher_id', $teacherId)->orderBy('name')->pluck('name');

        $taught = (clone $classes)
            ->whereHas('teachingAssignments', fn ($query) => $query->where('teacher_id', $teacherId))
            ->with(['teachingAssignments' => fn ($query) => $query->where('teacher_id', $teacherId)->with('subject')])
            ->orderBy('grade_level')->orderBy('name')->get()
            ->map(fn (SchoolClass $class) => $class->name.' ('.$class->teachingAssignments->pluck('subject.name')->join(', ').')');

        return [
            'Chủ nhiệm lớp' => $homeroom->join(', ') ?: '—',
            'Lớp đang dạy' => $taught->join(' · ') ?: '—',
        ];
    }
}
