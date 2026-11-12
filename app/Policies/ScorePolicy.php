<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\ScoreStatus;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quyền nhập điểm trên từng ô điểm. Chỉ giáo viên có phân công đúng lớp và môn,
 * học kỳ chưa khóa, và điểm còn là nháp. Chủ nhiệm không có quyền này.
 */
class ScorePolicy
{
    public function create(User $user, Student $student, int $subjectId, Semester $semester): bool
    {
        return $this->canEnter($user, $student, $subjectId, $semester);
    }

    public function update(User $user, Score $score): bool
    {
        return $score->status === ScoreStatus::Draft
            && $this->canEnter($user, $score->student, $score->subject_id, $score->semester);
    }

    public function delete(User $user, Score $score): bool
    {
        return $this->update($user, $score);
    }

    private function canEnter(User $user, Student $student, int $subjectId, Semester $semester): bool
    {
        return match ($user->role) {
            Role::Teacher => $this->teacherCanEnter($user, $student, $subjectId, $semester),
            // Admin sửa điểm đã công bố thuộc Thẻ 3; học sinh và phụ huynh không bao giờ nhập điểm.
            Role::Admin, Role::Student, Role::Guardian => false,
        };
    }

    private function teacherCanEnter(User $user, Student $student, int $subjectId, Semester $semester): bool
    {
        if ($user->school_id !== $student->school_id || $user->school_id !== $semester->school_id) {
            return false;
        }

        if ($semester->grades_locked_at !== null) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        if ($teacherId === null) {
            return false;
        }

        return ClassStudent::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->whereHas('schoolClass', function (Builder $query) use ($teacherId, $subjectId) {
                $query->whereIn(
                    'id',
                    TeachingAssignment::query()
                        ->select('class_id')
                        ->where('teacher_id', $teacherId)
                        ->where('subject_id', $subjectId),
                );
            })
            ->exists();
    }
}