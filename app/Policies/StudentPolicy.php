<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Student;
use App\Models\User;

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
            // Giáo viên chỉ được xem theo lớp/môn được phân công: mở ở Thẻ 2, tạm thời từ chối.
            Role::Teacher => false,
        };
    }
}
