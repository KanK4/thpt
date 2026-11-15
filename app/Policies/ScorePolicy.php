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
 *
 * Công bố và thu hồi công bố theo cùng nguyên tắc: ai nhập thì người đó công bố và thu hồi.
 * Công bố đi theo lô (một phân công trong một học kỳ, kiểm quyền một lần); thu hồi đi từng ô điểm.
 * Học kỳ đã khóa thì không ai làm được; khóa và mở khóa học kỳ thuộc SemesterPolicy.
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

    /** Công bố điểm nháp theo lô: một phân công (lớp + môn) trong một học kỳ. */
    public function publish(User $user, TeachingAssignment $assignment, Semester $semester): bool
    {
        return match ($user->role) {
            Role::Teacher => $this->teacherCanPublish($user, $assignment, $semester),
            Role::Admin, Role::Student, Role::Guardian => false,
        };
    }

    /** Thu hồi công bố một ô điểm (đã công bố thành nháp). */
    public function unpublish(User $user, Score $score): bool
    {
        return $score->status === ScoreStatus::Published
            && $this->canEnter($user, $score->student, $score->subject_id, $score->semester);
    }

    private function canEnter(User $user, Student $student, int $subjectId, Semester $semester): bool
    {
        return match ($user->role) {
            Role::Teacher => $this->teacherCanEnter($user, $student, $subjectId, $semester),
            // Admin không nhập, sửa hay công bố điểm (chỉ khóa và mở khóa học kỳ); học sinh và phụ huynh không bao giờ nhập điểm.
            Role::Admin, Role::Student, Role::Guardian => false,
        };
    }

    private function teacherCanPublish(User $user, TeachingAssignment $assignment, Semester $semester): bool
    {
        if ($user->school_id !== $assignment->school_id || $user->school_id !== $semester->school_id) {
            return false;
        }

        if ($semester->isLocked()) {
            return false;
        }

        // Học kỳ phải cùng năm học với lớp của phân công.
        if ($assignment->schoolClass->academic_year_id !== $semester->academic_year_id) {
            return false;
        }

        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');

        return $teacherId !== null && $teacherId === $assignment->teacher_id;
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