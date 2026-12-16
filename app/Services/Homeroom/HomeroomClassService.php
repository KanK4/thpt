<?php

namespace App\Services\Homeroom;

use App\Enums\Role;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lớp chủ nhiệm của một giáo viên trong năm học hiện tại và danh sách học sinh đang học lớp đó.
 * Quyền mở trang do SchoolClassPolicy::manageHomeroom kiểm ở route.
 */
final class HomeroomClassService
{
    /** @return Collection<int, SchoolClass> xếp theo tên lớp; rỗng nếu không chủ nhiệm lớp nào */
    public function classesFor(User $user): Collection
    {
        if ($user->role !== Role::Teacher) {
            return new Collection();
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null) {
            return new Collection();
        }

        return SchoolClass::query()
            ->where('school_id', $user->school_id)
            ->where('homeroom_teacher_id', $teacherId)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, Student> theo mã học sinh, không gồm em đã rời lớp */
    public function studentsOf(SchoolClass $class): Collection
    {
        return Student::query()
            ->whereIn(
                'id',
                ClassStudent::query()
                    ->select('student_id')
                    ->where('class_id', $class->id)
                    ->where('academic_year_id', $class->academic_year_id)
                    ->whereNull('left_at'),
            )
            ->orderBy('student_code')
            ->get();
    }
}
