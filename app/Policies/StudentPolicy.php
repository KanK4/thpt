<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClassStudent;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lớp phân quyền thứ hai: quyền trên từng hồ sơ học sinh cụ thể.
 */
class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        return match ($user->role) {
            Role::Admin => $user->school_id === $student->school_id,
            Role::Student => $student->user_id === $user->id,
            Role::Guardian => $student->parent_user_id === $user->id,
            Role::Teacher => $this->teachesOrAdvises($user, $student),
        };
    }

    /** Quyền GHI trên hồ sơ học sinh (đặt mục tiêu, chọn tổ hợp): chỉ chính học sinh; phụ huynh, giáo viên, admin chỉ xem. */
    public function manage(User $user, Student $student): bool
    {
        return match ($user->role) {
            Role::Student => $student->user_id === $user->id,
            Role::Admin, Role::Teacher, Role::Guardian => false,
        };
    }

    /** Quyền CHAT với Trợ lý AI trên hồ sơ học sinh: chỉ chính học sinh; phụ huynh, giáo viên, admin không chat và không xem lịch sử chat. */
    public function chat(User $user, Student $student): bool
    {
        return match ($user->role) {
            Role::Student => $student->user_id === $user->id,
            Role::Admin, Role::Teacher, Role::Guardian => false,
        };
    }

    /**
     * Giáo viên được xem học sinh nếu, trong năm học hiện tại, học sinh đó ở lớp
     * mà giáo viên chủ nhiệm hoặc có ít nhất một phân công dạy.
     */
    private function teachesOrAdvises(User $user, Student $student): bool
    {
        if ($user->school_id !== $student->school_id) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null) {
            return false;
        }

        return ClassStudent::query()
            ->where('student_id', $student->id)
            ->whereHas('academicYear', fn (Builder $query) => $query->where('is_current', true))
            ->whereHas('schoolClass', function (Builder $query) use ($teacherId) {
                $query->where('homeroom_teacher_id', $teacherId)
                    ->orWhereIn(
                        'id',
                        TeachingAssignment::query()->select('class_id')->where('teacher_id', $teacherId),
                    );
            })
            ->exists();
    }
}