<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;

/**
 * Quyền chủ nhiệm suy ra từ dữ liệu, không phải vai trò riêng: chỉ giáo viên đang chủ nhiệm
 * chính lớp đó, cùng trường, và lớp thuộc năm học hiện tại.
 */
class SchoolClassPolicy
{
    public function manageHomeroom(User $user, SchoolClass $class): bool
    {
        return match ($user->role) {
            Role::Teacher => $this->isHomeroomTeacher($user, $class),
            Role::Admin, Role::Student, Role::Guardian => false,
        };
    }

    private function isHomeroomTeacher(User $user, SchoolClass $class): bool
    {
        if ($user->school_id !== $class->school_id || $class->homeroom_teacher_id === null) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null || (int) $teacherId !== (int) $class->homeroom_teacher_id) {
            return false;
        }

        return $class->academicYear()->where('is_current', true)->exists();
    }
}
