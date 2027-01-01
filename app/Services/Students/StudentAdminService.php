<?php

namespace App\Services\Students;

use App\Enums\ActivityAction;
use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT admin sửa thông tin, cho nghỉ học và cho đi học lại một học sinh.
 * Mỗi thao tác chạy trong transaction, kiểm quyền bằng SchoolPolicy::manageAccounts và ghi activity_logs.
 * Không xóa dữ liệu: điểm, điểm danh, nhận xét của học sinh đã nghỉ vẫn còn nguyên.
 */
final class StudentAdminService
{
    /** @param array{full_name: string, date_of_birth: string, gender: ?string, phone: ?string} $data */
    public function update(User $actor, Student $student, array $data): bool
    {
        return DB::transaction(function () use ($actor, $student, $data): bool {
            [$school, $student] = $this->lock($actor, $student);

            $oldName = $student->full_name;
            $parentName = trim((string) ($data['parent_name'] ?? ''));
            unset($data['parent_name']);
            $student->fill($data);
            $changed = count($student->getDirty());

            $parent = $student->parentUser;
            if ($parent !== null && $parentName !== '' && $parentName !== $parent->full_name) {
                $parent->forceFill(['full_name' => $parentName])->save();
                $changed++;
            }

            if ($changed === 0) {
                return false;
            }

            $student->save();

            if ($student->full_name !== $oldName) {
                $student->user?->forceFill(['full_name' => $student->full_name])->save();

                // Tên phụ huynh chỉ đổi theo khi vẫn là tên tự đặt "Phụ huynh <tên học sinh>".
                if ($student->parentUser?->full_name === $this->parentName($oldName)) {
                    $student->parentUser->forceFill(['full_name' => $this->parentName($student->full_name)])->save();
                }
            }

            $this->log($actor, $school, $student, ActivityAction::StudentUpdated, ['changed' => $changed]);

            return true;
        });
    }

    /** Chuyển trường hoặc thôi học: rời lớp của năm học hiện tại, khóa tài khoản học sinh và phụ huynh. */
    public function withdraw(User $actor, Student $student, StudentStatus $status): void
    {
        DB::transaction(function () use ($actor, $student, $status): void {
            [$school, $student] = $this->lock($actor, $student);

            if (! in_array($status, [StudentStatus::Transferred, StudentStatus::Dropped], true)) {
                throw ValidationException::withMessages(['status' => 'Hãy chọn "Chuyển trường" hoặc "Thôi học".']);
            }

            if ($student->status !== StudentStatus::Active) {
                throw ValidationException::withMessages(['status' => 'Học sinh này không còn ở trạng thái đang học.']);
            }

            $student->forceFill(['status' => $status])->save();

            $year = $this->currentYear($school);
            if ($year !== null) {
                ClassStudent::query()
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $year->id)
                    ->whereNull('left_at')
                    ->update(['left_at' => today()->toDateString()]);
            }

            // Đơn xin nghỉ còn chờ duyệt không còn ý nghĩa khi học sinh đã nghỉ học.
            LeaveRequest::query()
                ->where('student_id', $student->id)
                ->where('status', LeaveStatus::Pending->value)
                ->update(['status' => LeaveStatus::Cancelled->value]);

            $this->setAccounts($student, false);
            $this->log($actor, $school, $student, ActivityAction::StudentWithdrawn, ['status' => $status->value]);
        });
    }

    /** Đi học lại: xếp vào một lớp của năm học hiện tại và mở lại hai tài khoản. */
    public function restore(User $actor, Student $student, ?int $classId): void
    {
        DB::transaction(function () use ($actor, $student, $classId): void {
            [$school, $student] = $this->lock($actor, $student);

            if ($student->status === StudentStatus::Active) {
                throw ValidationException::withMessages(['class_id' => 'Học sinh này đang học rồi.']);
            }

            $year = $this->currentYear($school);
            if ($year !== null) {
                $class = SchoolClass::query()
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $year->id)
                    ->find($classId);

                if ($class === null) {
                    throw ValidationException::withMessages(['class_id' => 'Hãy chọn lớp của năm học hiện tại.']);
                }

                $membership = ClassStudent::query()
                    ->with('schoolClass')
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $year->id)
                    ->first();

                // Cùng năm học thì không được đổi khối, vì điểm đã nhập tính theo số cột của khối cũ.
                if ($membership !== null && $membership->schoolClass->grade_level !== $class->grade_level) {
                    throw ValidationException::withMessages(['class_id' => "Học sinh đã học khối {$membership->schoolClass->grade_level} trong năm này, hãy chọn lớp cùng khối."]);
                }

                if ($membership === null) {
                    ClassStudent::create([
                        'class_id' => $class->id,
                        'student_id' => $student->id,
                        'academic_year_id' => $year->id,
                        'joined_at' => today()->toDateString(),
                    ]);
                } else {
                    $membership->update(['class_id' => $class->id, 'left_at' => null]);
                    app(\App\Services\Attendance\LeaveRequestService::class)->moveToClass($actor, [(int) $student->id], $class);
                }
            }

            $student->forceFill(['status' => StudentStatus::Active])->save();
            $this->setAccounts($student, true);
            $this->log($actor, $school, $student, ActivityAction::StudentRestored, array_filter(['class_id' => $year === null ? null : $classId]));
        });
    }

    /** @return array{0: School, 1: Student} */
    private function lock(User $actor, Student $student): array
    {
        $school = School::query()->lockForUpdate()->findOrFail($actor->school_id);
        Gate::forUser($actor)->authorize('manageAccounts', $school);

        $student = Student::query()->where('school_id', $school->id)->lockForUpdate()->findOrFail($student->id);

        return [$school, $student];
    }

    private function currentYear(School $school): ?AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first();
    }

    private function setAccounts(Student $student, bool $active): void
    {
        foreach (array_filter([$student->user, $student->parentUser]) as $user) {
            // Phụ huynh còn con khác đang học hoặc đã tốt nghiệp thì không khóa.
            if (! $active && $user->id === $student->parent_user_id && Student::query()
                ->where('parent_user_id', $user->id)->whereKeyNot($student->id)
                ->whereIn('status', [StudentStatus::Active->value, StudentStatus::Graduated->value])->exists()) {
                continue;
            }
            // Đi học lại không mở tài khoản mà quản trị đã khóa tay.
            if ($active && app(\App\Services\Accounts\AccountService::class)->lockedByAdmin($user)) {
                continue;
            }

            $user->forceFill(['is_active' => $active])->save();

            if (! $active) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }
    }

    private function parentName(string $studentName): string
    {
        return mb_substr('Phụ huynh '.$studentName, 0, 150);
    }

    /** @param array<string, mixed> $details */
    private function log(User $actor, School $school, Student $student, ActivityAction $action, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'action' => $action->value,
            'subject_type' => 'student',
            'subject_id' => $student->id,
            'details' => $details,
        ]);
    }
}
