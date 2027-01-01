<?php

namespace App\Services\Accounts;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\ClassStudent;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT admin tạo giáo viên, tạo tài khoản phụ huynh, cấp lại mật khẩu và tạm khóa tài khoản.
 * Mỗi thao tác chạy trong transaction, kiểm quyền bằng SchoolPolicy::manageAccounts và ghi activity_logs
 * (nhật ký KHÔNG chứa mật khẩu). Mật khẩu chỉ trả về một lần cho người gọi để hiển thị.
 */
final class AccountService
{
    private const PASSWORD_LENGTH = 10;

    /** Bỏ các ký tự dễ nhầm (0 O, 1 l I). */
    private const PASSWORD_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    /**
     * @param array<int|string, array{teacher_code: string, full_name: string, phone?: ?string}> $rows khóa mảng giữ nguyên để báo lỗi đúng dòng
     * @return list<array{label: string, full_name: string, username: string, password: string}>
     */
    public function createTeachers(User $actor, School $school, array $rows): array
    {
        return DB::transaction(function () use ($actor, $school, $rows): array {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);
            Gate::forUser($actor)->authorize('manageAccounts', $school);

            $errors = [];
            foreach ($rows as $key => $row) {
                $code = trim($row['teacher_code']);
                $username = 'GV'.$code;

                if (Teacher::query()->where('school_id', $school->id)->where('teacher_code', $code)->exists()) {
                    $errors["teachers.$key.teacher_code"] = "Mã giáo viên {$code} đã có trong trường.";
                } elseif (User::query()->where('username', $username)->exists()) {
                    $errors["teachers.$key.teacher_code"] = "Tên đăng nhập {$username} đã được dùng.";
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $credentials = [];
            foreach ($rows as $row) {
                $code = trim($row['teacher_code']);
                $name = trim($row['full_name']);
                $password = $this->password();

                $user = User::create([
                    'school_id' => $school->id,
                    'username' => 'GV'.$code,
                    'password' => $password,
                    'role' => Role::Teacher,
                    'full_name' => $name,
                    'must_change_password' => false,
                    'is_active' => true,
                ]);

                Teacher::create([
                    'school_id' => $school->id,
                    'user_id' => $user->id,
                    'teacher_code' => $code,
                    'full_name' => $name,
                    'phone' => ($row['phone'] ?? '') !== '' ? trim((string) $row['phone']) : null,
                    'date_of_birth' => $row['date_of_birth'] ?? null,
                    'gender' => $row['gender'] ?? null,
                    'address' => $row['address'] ?? null,
                    'subject_id' => $row['subject_id'] ?? null,
                ]);

                $credentials[] = ['label' => 'Giáo viên', 'full_name' => $name, 'username' => $user->username, 'password' => $password];
            }

            $this->log($actor, $school, ActivityAction::TeachersCreated, 'school', $school->id, ['count' => count($credentials)]);

            return $credentials;
        });
    }

    /**
     * Tạo tài khoản phụ huynh (PH + mã học sinh) cho học sinh chưa có.
     *
     * @return array{label: string, full_name: string, username: string, password: string}
     */
    public function createParent(User $actor, School $school, string $studentCode, ?string $fullName): array
    {
        return DB::transaction(function () use ($actor, $school, $studentCode, $fullName): array {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);
            Gate::forUser($actor)->authorize('manageAccounts', $school);

            $student = Student::query()
                ->where('school_id', $school->id)
                ->where('student_code', trim($studentCode))
                ->lockForUpdate()
                ->first();

            if ($student === null) {
                throw ValidationException::withMessages(['student_code' => 'Không tìm thấy học sinh có mã này trong trường.']);
            }

            if ($student->parent_user_id !== null) {
                throw ValidationException::withMessages(['student_code' => 'Học sinh này đã có tài khoản phụ huynh.']);
            }

            $username = 'PH'.$student->student_code;
            if (User::query()->where('username', $username)->exists()) {
                throw ValidationException::withMessages(['student_code' => "Tên đăng nhập {$username} đã được dùng."]);
            }

            $name = trim((string) $fullName) !== ''
                ? trim((string) $fullName)
                : mb_substr('Phụ huynh '.$student->full_name, 0, 150);
            $password = $this->password();

            $user = User::create([
                'school_id' => $school->id,
                'username' => $username,
                'password' => $password,
                'role' => Role::Guardian,
                'full_name' => $name,
                'must_change_password' => false,
                'is_active' => true,
            ]);

            $student->forceFill(['parent_user_id' => $user->id])->save();

            $this->log($actor, $school, ActivityAction::ParentCreated, 'student', $student->id, ['username' => $username]);

            return ['label' => 'Phụ huynh', 'full_name' => $name, 'username' => $username, 'password' => $password];
        });
    }

    /** Gắn một học sinh chưa có phụ huynh vào tài khoản phụ huynh đã có (anh chị em dùng chung). */
    public function linkParent(User $actor, School $school, string $studentCode, string $username): void
    {
        DB::transaction(function () use ($actor, $school, $studentCode, $username): void {
            Gate::forUser($actor)->authorize('manageAccounts', $school);

            $student = Student::query()->where('school_id', $school->id)
                ->where('student_code', trim($studentCode))->lockForUpdate()->first();
            $parent = User::query()->where('school_id', $school->id)
                ->where('username', trim($username))->where('role', Role::Guardian->value)->first();

            if ($student === null || $student->parent_user_id !== null) {
                throw ValidationException::withMessages(['link_code' => 'Không có học sinh mã này, hoặc em đó đã có phụ huynh.']);
            }
            if ($parent === null) {
                throw ValidationException::withMessages(['link_parent' => 'Không tìm thấy tài khoản phụ huynh này.']);
            }

            $student->forceFill(['parent_user_id' => $parent->id])->save();
            // Tài khoản bị khóa tự động do con khác nghỉ học: gắn con đang học thì mở lại.
            if ($student->status === StudentStatus::Active && ! $parent->is_active && ! $this->lockedByAdmin($parent)) {
                $parent->forceFill(['is_active' => true])->save();
            }
            $this->log($actor, $school, ActivityAction::ParentLinked, 'student', $student->id, ['username' => $parent->username]);
        });
    }

    /** Gỡ liên kết, chỉ khi tài khoản còn con khác (không để tài khoản mồ côi). */
    public function unlinkParent(User $actor, School $school, Student $student): void
    {
        DB::transaction(function () use ($actor, $school, $student): void {
            Gate::forUser($actor)->authorize('manageAccounts', $school);

            $parent = $student->school_id === $school->id ? $student->parentUser : null;
            abort_if($parent === null || Student::query()->where('parent_user_id', $parent->id)->lockForUpdate()->count() < 2, 404);

            $student->forceFill(['parent_user_id' => null])->save();
            $this->removeNotices($parent, $student);
            $this->log($actor, $school, ActivityAction::ParentUnlinked, 'student', $student->id, ['username' => $parent->username]);
        });
    }

    /** Tài khoản đang bị quản trị khóa tay (khác với khóa tự động khi học sinh nghỉ học). */
    public function lockedByAdmin(User $user): bool
    {
        return ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->whereIn('action', [ActivityAction::UserActivated->value, ActivityAction::UserDeactivated->value])
            ->latest('id')
            ->first()?->getRawOriginal('action') === ActivityAction::UserDeactivated->value;
    }

    /** Phụ huynh cũ không được đọc tiếp thông báo riêng của em này, và thông báo của lớp không còn con nào học. */
    private function removeNotices(User $parent, Student $student): void
    {
        $others = Student::query()->where('parent_user_id', $parent->id)->pluck('id');
        $classIds = ClassStudent::query()->where('student_id', $student->id)
            ->whereNotIn('class_id', ClassStudent::query()->select('class_id')->whereIn('student_id', $others))
            ->pluck('class_id');

        AnnouncementRecipient::query()
            ->where('user_id', $parent->id)
            ->whereIn('announcement_id', Announcement::query()->select('id')->where(fn ($q) => $q
                ->where('student_id', $student->id)
                ->orWhere(fn ($w) => $w->whereNull('student_id')->whereIn('class_id', $classIds))))
            ->delete();
    }

    /**
     * Cấp mật khẩu ngẫu nhiên mới, mở khóa đăng nhập sai, đăng xuất mọi phiên đang mở của tài khoản đó.
     *
     * @return array{label: string, full_name: string, username: string, password: string}
     */
    public function resetPassword(User $actor, User $target): array
    {
        return DB::transaction(function () use ($actor, $target): array {
            $school = $this->authorizeTarget($actor, $target);
            $password = $this->password();

            $target->forceFill([
                'password' => $password,
                'must_change_password' => false,
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $this->log($actor, $school, ActivityAction::PasswordReset, 'user', $target->id, ['username' => $target->username, 'role' => $target->role->value]);

            return ['label' => $target->role->label(), 'full_name' => $target->full_name, 'username' => $target->username, 'password' => $password];
        });
    }

    /** Tạm khóa hoặc mở lại tài khoản. Tạm khóa thì đăng xuất mọi phiên đang mở. Trả về true nếu có đổi. */
    public function setActive(User $actor, User $target, bool $active): bool
    {
        return DB::transaction(function () use ($actor, $target, $active): bool {
            $school = $this->authorizeTarget($actor, $target);

            if ($target->is_active === $active) {
                return false;
            }

            $target->forceFill(['is_active' => $active])->save();

            if (! $active) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            $this->log(
                $actor,
                $school,
                $active ? ActivityAction::UserActivated : ActivityAction::UserDeactivated,
                'user',
                $target->id,
                ['username' => $target->username, 'role' => $target->role->value],
            );

            return true;
        });
    }

    /** Chỉ tác động tài khoản giáo viên, phụ huynh, học sinh cùng trường; không bao giờ tác động quản trị. */
    private function authorizeTarget(User $actor, User $target): School
    {
        $school = School::query()->lockForUpdate()->findOrFail($actor->school_id);
        Gate::forUser($actor)->authorize('manageAccounts', $school);

        if ($target->school_id !== $school->id || $target->role === Role::Admin) {
            abort(404);
        }

        return $school;
    }

    /** @param array<string, mixed> $details */
    private function log(User $actor, School $school, ActivityAction $action, string $subjectType, int $subjectId, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'action' => $action->value,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'details' => $details,
        ]);
    }

    private function password(): string
    {
        $max = strlen(self::PASSWORD_ALPHABET) - 1;
        $password = '';

        for ($i = 0; $i < self::PASSWORD_LENGTH; $i++) {
            $password .= self::PASSWORD_ALPHABET[random_int(0, $max)];
        }

        return $password;
    }
}
