<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;

/**
 * Quyền mở trang nhập điểm của một phân công dạy (lớp + môn): chỉ chính giáo viên được phân công,
 * cùng trường, và lớp thuộc năm học hiện tại. Quyền nhập từng ô điểm vẫn do ScorePolicy kiểm.
 */
class TeachingAssignmentPolicy
{
    public function view(User $user, TeachingAssignment $assignment): bool
    {
        return match ($user->role) {
            Role::Teacher => $this->teacherOwns($user, $assignment),
            Role::Admin, Role::Student, Role::Guardian => false,
        };
    }

    private function teacherOwns(User $user, TeachingAssignment $assignment): bool
    {
        if ($user->school_id !== $assignment->school_id) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null || $teacherId !== $assignment->teacher_id) {
            return false;
        }

        return $assignment->schoolClass()
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->exists();
    }
}
