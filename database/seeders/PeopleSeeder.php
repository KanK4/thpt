<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;

/**
 * DỮ LIỆU MẪU: 1 admin, 30 giáo viên, 12 lớp (năm hiện tại) + 8 lớp (năm trước),
 * 450 học sinh, 450 phụ huynh, xếp lớp và phân công giảng dạy.
 *
 * Mật khẩu (HỖN HỢP):
 *   admin   -> Admin@12345      GV001 -> Giaovien@12345
 *   HS001   -> Hocsinh@12345    PH001 -> Phuhuynh@12345
 *   mọi tài khoản còn lại -> Demo@12345 (buộc đổi lần đầu)
 * Đây là mật khẩu mẫu để thử nghiệm, KHÔNG dùng cho dữ liệu thật.
 */
class PeopleSeeder extends Seeder
{
    private const STUDENTS = 450;

    private const FAMILY = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý'];

    private const MALE_MIDDLE = ['Văn', 'Hữu', 'Minh', 'Quang', 'Đức', 'Gia'];

    private const MALE_FIRST = ['An', 'Bình', 'Cường', 'Dũng', 'Hải', 'Hiếu', 'Hùng', 'Khánh', 'Long', 'Nam', 'Phúc', 'Quân', 'Sơn', 'Thắng', 'Tuấn', 'Việt'];

    private const FEMALE_MIDDLE = ['Thị', 'Ngọc', 'Thu', 'Khánh', 'Phương', 'Bảo'];

    private const FEMALE_FIRST = ['Anh', 'Chi', 'Dung', 'Giang', 'Hà', 'Hương', 'Lan', 'Linh', 'Mai', 'Ngân', 'Nhung', 'Oanh', 'Thảo', 'Trang', 'Vy', 'Yến'];

    public function run(): void
    {
        mt_srand(2026); // cố định hạt giống để lần nào nạp cũng ra cùng dữ liệu

        $school = School::firstOrFail();
        $current = AcademicYear::where('is_current', true)->firstOrFail();
        $previous = AcademicYear::where('is_current', false)->firstOrFail();
        $shared = Hash::make('Demo@12345');
        $now = now();

        $this->makeUser($school, 'admin', 'Quản trị trường THPT ABC', Role::Admin, Hash::make('Admin@12345'), false);

        // ----- 30 giáo viên, mỗi người dạy 1 môn (12 môn chia vòng tròn) -----
        $subjects = Subject::orderBy('id')->get();
        $teachers = [];
        $bySubject = [];
        for ($i = 1; $i <= 30; $i++) {
            $fixed = $i === 1;
            $code = sprintf('GV%03d', $i);
            $name = $this->fullName(mt_rand(0, 1) ? 'male' : 'female');
            $user = $this->makeUser($school, $code, $name, Role::Teacher, $fixed ? Hash::make('Giaovien@12345') : $shared, ! $fixed);
            $teacher = Teacher::create([
                'school_id' => $school->id, 'user_id' => $user->id,
                'teacher_code' => $code, 'full_name' => $name, 'phone' => $this->phone(),
            ]);
            $teachers[] = $teacher;
            $subject = $subjects[($i - 1) % $subjects->count()];
            $bySubject[$subject->id][] = $teacher;
        }

        // ----- Lớp: 12A1..12A4, 11A1..11A4, 10A1..10A4 -----
        $classNames = [];
        foreach ([12, 11, 10] as $grade) {
            foreach ([1, 2, 3, 4] as $n) {
                $classNames[] = [$grade, $grade . 'A' . $n];
            }
        }

        $classes = [];      // năm hiện tại, khóa theo tên lớp
        $prevClasses = [];  // năm trước (chỉ khối 10 và 11), khóa theo tên lớp
        foreach ($classNames as $idx => [$grade, $name]) {
            $classes[$name] = SchoolClass::create([
                'school_id' => $school->id, 'academic_year_id' => $current->id,
                'name' => $name, 'grade_level' => $grade, 'homeroom_teacher_id' => $teachers[$idx]->id,
            ]);
            $this->assign($classes[$name], $idx, $subjects, $bySubject);

            if ($grade <= 11) {
                $prevClasses[$name] = SchoolClass::create([
                    'school_id' => $school->id, 'academic_year_id' => $previous->id,
                    'name' => $name, 'grade_level' => $grade, 'homeroom_teacher_id' => $teachers[$idx]->id,
                ]);
                $this->assign($prevClasses[$name], $idx, $subjects, $bySubject);
            }
        }

        // ----- 450 học sinh + 450 phụ huynh, chia vòng tròn vào 12 lớp (HS001 vào 12A1) -----
        $enroll = [];
        for ($i = 0; $i < self::STUDENTS; $i++) {
            [$grade, $className] = $classNames[$i % 12];
            $fixed = $i === 0;
            $code = sprintf('%03d', $i + 1);
            $gender = $fixed ? 'male' : (mt_rand(0, 1) ? 'male' : 'female');
            $name = $fixed ? 'Nguyễn Văn A' : $this->fullName($gender);
            $family = explode(' ', $name)[0];
            $dob = $fixed ? Carbon::create(2008, 3, 15) : Carbon::create(2020 - $grade, mt_rand(1, 12), mt_rand(1, 28));

            $studentUser = $this->makeUser($school, 'HS' . $code, $name, Role::Student, $fixed ? Hash::make('Hocsinh@12345') : $shared, ! $fixed);
            $parentName = $fixed ? 'Nguyễn Văn B' : $this->fullName(mt_rand(0, 1) ? 'male' : 'female', $family);
            $parentUser = $this->makeUser($school, 'PH' . $code, $parentName, Role::Guardian, $fixed ? Hash::make('Phuhuynh@12345') : $shared, ! $fixed);

            $student = Student::create([
                'school_id' => $school->id, 'user_id' => $studentUser->id, 'parent_user_id' => $parentUser->id,
                'student_code' => $code, 'full_name' => $name, 'date_of_birth' => $dob,
                'gender' => $gender === 'male' ? 'Nam' : 'Nữ', 'phone' => $this->phone(),
                'status' => StudentStatus::Active,
            ]);

            $enroll[] = $this->enrollRow($classes[$className]->id, $student->id, $current->id, '2026-09-05', $now);
            if ($grade > 10) {
                $prevName = ($grade - 1) . substr($className, 2); // 12A1 -> 11A1
                $enroll[] = $this->enrollRow($prevClasses[$prevName]->id, $student->id, $previous->id, '2025-09-05', $now);
            }
        }
        DB::table('class_students')->insert($enroll);
    }

    private function makeUser(School $school, string $username, string $fullName, Role $role, string $hash, bool $mustChange): User
    {
        return User::create([
            'school_id' => $school->id, 'username' => $username, 'password' => $hash,
            'role' => $role, 'full_name' => $fullName, 'must_change_password' => $mustChange, 'is_active' => true,
        ]);
    }

    private function assign(SchoolClass $class, int $idx, $subjects, array $bySubject): void
    {
        foreach ($subjects as $subject) {
            $pool = $bySubject[$subject->id];
            TeachingAssignment::create([
                'school_id' => $class->school_id, 'teacher_id' => $pool[$idx % count($pool)]->id,
                'class_id' => $class->id, 'subject_id' => $subject->id,
            ]);
        }
    }

    private function enrollRow(int $classId, int $studentId, int $yearId, string $joined, Carbon $now): array
    {
        return [
            'class_id' => $classId, 'student_id' => $studentId, 'academic_year_id' => $yearId,
            'joined_at' => $joined, 'left_at' => null, 'created_at' => $now, 'updated_at' => $now,
        ];
    }

    private function pick(array $list): string
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    private function fullName(string $gender, ?string $family = null): string
    {
        $male = $gender === 'male';

        return ($family ?? $this->pick(self::FAMILY)) . ' '
            . $this->pick($male ? self::MALE_MIDDLE : self::FEMALE_MIDDLE) . ' '
            . $this->pick($male ? self::MALE_FIRST : self::FEMALE_FIRST);
    }

    private function phone(): string
    {
        return '09' . mt_rand(10000000, 99999999);
    }
}
