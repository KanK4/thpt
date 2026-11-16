<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Semester;
use App\Models\User;

/**
 * Quyền khóa và mở khóa điểm của một học kỳ: chỉ quản trị trường cùng trường.
 * Giáo viên, học sinh, phụ huynh không bao giờ khóa hay mở khóa.
 * Việc học kỳ đã khóa hay chưa là nghiệp vụ của SemesterLockService, không kiểm ở đây.
 */
class SemesterPolicy
{
    public function lock(User $user, Semester $semester): bool
    {
        return $this->manage($user, $semester);
    }

    public function unlock(User $user, Semester $semester): bool
    {
        return $this->manage($user, $semester);
    }

    private function manage(User $user, Semester $semester): bool
    {
        return match ($user->role) {
            Role::Admin => $user->school_id === $semester->school_id,
            Role::Teacher, Role::Student, Role::Guardian => false,
        };
    }
}
