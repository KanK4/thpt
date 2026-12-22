<?php

namespace App\Services\Imports;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT ghi danh sách học sinh nhập từ tệp. Trong một transaction: khóa dòng trường, kiểm quyền bằng
 * SchoolPolicy::importStudents, kiểm lại toàn bộ các dòng bằng StudentImportValidator (vì từ lúc xem trước đến lúc
 * xác nhận dữ liệu có thể đã đổi), rồi tạo học sinh, xếp lớp, tài khoản HS<mã> và PH<mã> với mật khẩu ngẫu nhiên.
 * Một dòng lỗi thì không ghi gì; ghi dở chừng thì rollback tất cả. Ghi activity_logs cùng transaction.
 */
final class StudentImportService
{
    private const SUBJECT_TYPE = 'school';

    private const PASSWORD_LENGTH = 10;

    /** Bỏ các ký tự dễ nhầm (0 O, 1 l I). */
    private const PASSWORD_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    public function __construct(
        private readonly ?StudentImportValidator $validator = null,
    ) {}

    /**
     * @param list<StudentImportRow> $rows
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException nếu không có quyền
     * @throws ValidationException khóa "file" nếu không có dòng nào hoặc còn dòng lỗi
     */
    public function import(User $actor, School $school, array $rows): StudentImportResult
    {
        return DB::transaction(function () use ($actor, $school, $rows): StudentImportResult {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);

            Gate::forUser($actor)->authorize('importStudents', $school);

            $report = ($this->validator ?? new StudentImportValidator())->validate($school->id, $rows);

            if ($report->total() === 0) {
                throw ValidationException::withMessages(['file' => 'Tệp không có dòng dữ liệu nào.']);
            }

            if (! $report->isValid()) {
                throw ValidationException::withMessages([
                    'file' => "Tệp còn {$report->invalidCount()} dòng lỗi, chưa nhập được.",
                ]);
            }

            $credentials = [];

            foreach ($report->rows as $row) {
                $credentials[] = $this->createOne($school, $report, $row);
            }

            ActivityLog::query()->create([
                'school_id' => $school->id,
                'user_id' => $actor->id,
                'action' => ActivityAction::StudentsImported->value,
                'subject_type' => self::SUBJECT_TYPE,
                'subject_id' => $school->id,
                'details' => ['count' => count($credentials), 'academic_year_id' => $report->academicYearId],
            ]);

            return new StudentImportResult($credentials);
        });
    }

    /**
     * Thêm MỘT học sinh từ biểu mẫu (Việc 10): cùng cách kiểm tra và tạo tài khoản như nhập từ tệp.
     * Lỗi trả về ở khóa "student_code" để hiện đúng thông báo, không ghi gì nếu có lỗi.
     *
     * @return array{student_code: string, full_name: string, class_name: string, student_username: string, student_password: string, parent_username: string, parent_password: string}
     */
    public function addOne(User $actor, School $school, StudentImportRow $row): array
    {
        return DB::transaction(function () use ($actor, $school, $row): array {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);

            Gate::forUser($actor)->authorize('importStudents', $school);

            $report = ($this->validator ?? new StudentImportValidator())->validate($school->id, [$row]);

            if (! $report->isValid()) {
                throw ValidationException::withMessages(['student_code' => $report->errorsFor($row->line)]);
            }

            $created = $this->createOne($school, $report, $row);

            ActivityLog::query()->create([
                'school_id' => $school->id,
                'user_id' => $actor->id,
                'action' => ActivityAction::StudentCreated->value,
                'subject_type' => 'student',
                'subject_id' => Student::query()->where('school_id', $school->id)->where('student_code', $row->studentCode)->value('id'),
                'details' => ['username' => $created['student_username']],
            ]);

            return $created;
        });
    }

    /** @return array{student_code: string, full_name: string, class_name: string, student_username: string, student_password: string, parent_username: string, parent_password: string} */
    private function createOne(School $school, StudentImportReport $report, StudentImportRow $row): array
    {
        $studentPassword = $this->password();
        $parentPassword = $this->password();

        $studentUser = User::create([
            'school_id' => $school->id,
            'username' => 'HS'.$row->studentCode,
            'password' => $studentPassword,
            'role' => Role::Student,
            'full_name' => $row->fullName,
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $parentUser = User::create([
            'school_id' => $school->id,
            'username' => 'PH'.$row->studentCode,
            'password' => $parentPassword,
            'role' => Role::Guardian,
            'full_name' => $row->parentName ?? mb_substr('Phụ huynh '.$row->fullName, 0, 150),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'parent_user_id' => $parentUser->id,
            'student_code' => $row->studentCode,
            'full_name' => $row->fullName,
            'date_of_birth' => $row->dateOfBirth,
            'gender' => $row->gender,
            'phone' => $row->phone,
            'parent_phone' => $row->parentPhone,
            'address' => $row->address,
            'status' => StudentStatus::Active,
        ]);

        ClassStudent::create([
            'class_id' => $report->classIdFor($row->line),
            'student_id' => $student->id,
            'academic_year_id' => $report->academicYearId,
            'joined_at' => today()->toDateString(),
        ]);

        return [
            'student_code' => $row->studentCode,
            'full_name' => $row->fullName,
            'class_name' => $row->className,
            'student_username' => $studentUser->username,
            'student_password' => $studentPassword,
            'parent_username' => $parentUser->username,
            'parent_password' => $parentPassword,
        ];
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