<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;

/**
 * Quyền quản trị cấp trường: bật/tắt Trợ lý AI và nhập danh sách học sinh. Chỉ quản trị cùng trường.
 */
class SchoolPolicy
{
    public function manageAi(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    public function importStudents(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    /** Thêm giáo viên, phụ huynh, cấp lại mật khẩu, tạm khóa tài khoản. */
    public function manageAccounts(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    /** Gửi thông báo tới cả trường, theo vai trò hoặc theo lớp. */
    public function sendAnnouncements(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    /** Xếp, sửa, nhập, sao chép thời khóa biểu lớp và giáo viên. */
    public function manageClasses(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    /** Môn học, tiết học, phòng học của trường. */
    public function manageCatalog(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    public function manageYears(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    public function viewActivity(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    public function manageTimetable(User $user, School $school): bool
    {
        return $this->isSchoolAdmin($user, $school);
    }

    private function isSchoolAdmin(User $user, School $school): bool
    {
        return match ($user->role) {
            Role::Admin => $user->school_id === $school->id,
            Role::Teacher, Role::Student, Role::Guardian => false,
        };
    }
}