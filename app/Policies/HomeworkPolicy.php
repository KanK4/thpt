<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Homework;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;

/**
 * Báo lịch cho lớp: tạo theo phân công dạy (dùng lại TeachingAssignmentPolicy::view);
 * sửa và xóa chỉ dành cho chính giáo viên đã tạo.
 */
class HomeworkPolicy
{
    public function create(User $user, TeachingAssignment $assignment): bool
    {
        return $user->can('view', $assignment);
    }

    public function update(User $user, Homework $homework): bool
    {
        return $this->owns($user, $homework);
    }

    public function delete(User $user, Homework $homework): bool
    {
        return $this->owns($user, $homework);
    }

    private function owns(User $user, Homework $homework): bool
    {
        if ($user->role !== Role::Teacher || $user->school_id !== $homework->school_id) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        return $teacherId !== null && $teacherId === $homework->teacher_id;
    }
}