<?php

namespace App\Services\Goals;

use App\Enums\SubjectType;
use App\Models\ClassStudent;
use App\Models\Goal;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT đặt, sửa, xóa mục tiêu học kỳ của học sinh.
 * Kiểm quyền bằng StudentPolicy::manage (chỉ chính học sinh). Chống trùng bằng code vì unique của MySQL
 * không chặn cột NULL: khóa dòng học sinh làm mutex rồi tìm theo (học sinh, học kỳ, môn hoặc NULL).
 * school_id và academic_year_id của mục tiêu lấy từ học kỳ, không nhận từ người dùng.
 */
final class GoalService
{
    /**
     * Đặt mục tiêu mới hoặc sửa mục tiêu đã có của cùng (học kỳ, môn). $subjectId null là mục tiêu ĐTB chung.
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu sai nghiệp vụ.
     *
     * @param string $value ví dụ "8", "8.5" (dấu phẩy đã được FormRequest đổi sang dấu chấm)
     */
    public function save(User $actor, Student $student, Semester $semester, ?int $subjectId, string $value): Goal
    {
        return DB::transaction(function () use ($actor, $student, $semester, $subjectId, $value): Goal {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);

            Gate::forUser($actor)->authorize('manage', $student);

            $target = $this->targetValue($value);
            $this->assertSemester($student, $semester);

            if ($subjectId !== null) {
                $this->assertSubject($student, $subjectId);
            }

            $goal = Goal::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $semester->academic_year_id)
                ->where('semester_id', $semester->id)
                ->when(
                    $subjectId === null,
                    fn ($query) => $query->whereNull('subject_id'),
                    fn ($query) => $query->where('subject_id', $subjectId),
                )
                ->first();

            if ($goal === null) {
                return Goal::create([
                    'school_id' => $student->school_id,
                    'student_id' => $student->id,
                    'academic_year_id' => $semester->academic_year_id,
                    'semester_id' => $semester->id,
                    'subject_id' => $subjectId,
                    'target_value' => $target,
                ]);
            }

            $goal->update(['target_value' => $target]);

            return $goal;
        });
    }

    /** Xóa một mục tiêu của chính học sinh. */
    public function delete(User $actor, Student $student, Goal $goal): void
    {
        DB::transaction(function () use ($actor, $student, $goal): void {
            Gate::forUser($actor)->authorize('manage', $student);

            if ($goal->student_id !== $student->id) {
                throw new AuthorizationException('Mục tiêu không thuộc học sinh này.');
            }

            $goal->delete();
        });
    }

    /** Học kỳ phải cùng trường, chưa kết thúc, và học sinh có lớp trong năm học đó. */
    private function assertSemester(Student $student, Semester $semester): void
    {
        if ($semester->school_id !== $student->school_id) {
            throw ValidationException::withMessages(['semester_id' => 'Học kỳ không hợp lệ.']);
        }

        if ($semester->end_date->lt(today())) {
            throw ValidationException::withMessages(['semester_id' => 'Học kỳ này đã kết thúc, không đặt mục tiêu mới được.']);
        }

        $enrolled = ClassStudent::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->exists();

        if (! $enrolled) {
            throw ValidationException::withMessages(['semester_id' => 'Bạn chưa học lớp nào trong năm học này.']);
        }
    }

    /** Môn phải cùng trường và là môn tính điểm. */
    private function assertSubject(Student $student, int $subjectId): void
    {
        $subject = Subject::query()->find($subjectId);

        if ($subject === null || $subject->school_id !== $student->school_id || $subject->type !== SubjectType::Scored) {
            throw ValidationException::withMessages(['subject_id' => 'Môn học không hợp lệ.']);
        }
    }

    /** Kiểm khoảng cho phép (config/grading.php, mục goals) và đổi về dạng decimal(4,2), ví dụ "8.50". */
    private function targetValue(string $value): string
    {
        $min = (int) str_replace('.', '', (string) config('grading.goals.min'));
        $max = (int) str_replace('.', '', (string) config('grading.goals.max'));

        if (! preg_match('/^(\d{1,2})(?:\.(\d))?$/', trim($value), $m)) {
            throw ValidationException::withMessages(['target_value' => 'Mục tiêu phải là một số, tối đa 1 chữ số thập phân.']);
        }

        $tenths = (int) $m[1] * 10 + (int) ($m[2] ?? 0);

        if ($tenths < $min || $tenths > $max) {
            throw ValidationException::withMessages([
                'target_value' => sprintf('Mục tiêu phải từ %s đến %s.', str_replace('.', ',', (string) config('grading.goals.min')), str_replace('.', ',', (string) config('grading.goals.max'))),
            ]);
        }

        return sprintf('%d.%d0', intdiv($tenths, 10), $tenths % 10);
    }
}