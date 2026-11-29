<?php

namespace Tests\Feature\Imports;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Imports\StudentImportRow;
use App\Services\Imports\StudentImportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Ghi danh sách học sinh nhập từ tệp: tạo đủ bản ghi, mật khẩu ngẫu nhiên, quyền, tất cả hoặc không gì cả, nhật ký.
 */
class StudentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private User $admin;

    private StudentImportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StudentImportService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);

        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
    }

    /** @param list<string> $errors */
    private function row(int $line, string $code, string $class = '12A1', array $errors = []): StudentImportRow
    {
        return new StudentImportRow($line, $code, "Hoc sinh {$code}", '2008-03-15', 'Nam', '0912345678', $class, $errors);
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    private function importedAccounts(): int
    {
        return User::query()->where(fn ($query) => $query->where('username', 'like', 'HS%')->orWhere('username', 'like', 'PH%'))->count();
    }

    public function test_tao_du_ho_so_xep_lop_va_hai_tai_khoan_cho_moi_dong(): void
    {
        $result = $this->service->import($this->admin, $this->school, [$this->row(2, '001', '12a1'), $this->row(3, '002')]);

        $this->assertSame(2, $result->created());
        $this->assertSame(2, Student::query()->count());
        $this->assertSame(4, $this->importedAccounts());

        $student = Student::query()->where('student_code', '001')->sole();
        $this->assertSame($this->school->id, $student->school_id);
        $this->assertSame('Hoc sinh 001', $student->full_name);
        $this->assertSame('2008-03-15', $student->date_of_birth->toDateString());
        $this->assertSame('Nam', $student->gender);
        $this->assertSame('0912345678', $student->phone);
        $this->assertSame(StudentStatus::Active, $student->status);

        $studentUser = User::query()->where('username', 'HS001')->sole();
        $parentUser = User::query()->where('username', 'PH001')->sole();
        $this->assertSame(Role::Student, $studentUser->role);
        $this->assertSame(Role::Guardian, $parentUser->role);
        $this->assertSame($this->school->id, $studentUser->school_id);
        $this->assertFalse($studentUser->must_change_password);
        $this->assertSame($studentUser->id, $student->user_id);
        $this->assertSame($parentUser->id, $student->parent_user_id);

        $enrollment = ClassStudent::query()->where('student_id', $student->id)->sole();
        $this->assertSame($this->class->id, $enrollment->class_id);
        $this->assertSame($this->year->id, $enrollment->academic_year_id);
    }

    public function test_mat_khau_ngau_nhien_rieng_tung_tai_khoan_va_khop_ban_bam(): void
    {
        $result = $this->service->import($this->admin, $this->school, [$this->row(2, '001'), $this->row(3, '002')]);

        $passwords = [];

        foreach ($result->credentials as $item) {
            $this->assertSame(10, strlen($item['student_password']));
            $this->assertSame(10, strlen($item['parent_password']));
            $this->assertNotSame($item['student_password'], $item['parent_password']);

            $this->assertTrue(Hash::check($item['student_password'], User::query()->where('username', $item['student_username'])->value('password')));
            $this->assertTrue(Hash::check($item['parent_password'], User::query()->where('username', $item['parent_username'])->value('password')));

            $passwords[] = $item['student_password'];
            $passwords[] = $item['parent_password'];
        }

        $this->assertCount(4, array_unique($passwords));
        $this->assertSame(['HS001', 'PH001', 'HS002', 'PH002'], [
            $result->credentials[0]['student_username'],
            $result->credentials[0]['parent_username'],
            $result->credentials[1]['student_username'],
            $result->credentials[1]['parent_username'],
        ]);
    }

    public function test_ghi_nhat_ky_hoat_dong_kem_so_dong(): void
    {
        $this->service->import($this->admin, $this->school, [$this->row(2, '001'), $this->row(3, '002')]);

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::StudentsImported->value, $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($this->school->id, $log->school_id);
        $this->assertSame('school', $log->subject_type);
        $this->assertSame($this->school->id, $log->subject_id);
        $this->assertSame(2, $log->details['count']);
        $this->assertSame($this->year->id, $log->details['academic_year_id']);
    }

    public function test_nguoi_khong_co_quyen_khong_nhap_duoc(): void
    {
        $others = [
            'admin truong khac' => User::factory()->passwordChanged()->admin()->create(['school_id' => School::factory()->create()->id]),
            'giao vien' => User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            'hoc sinh' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
            'phu huynh' => User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->import($user, $this->school, [$this->row(2, '001')]),
                "{$who} khong duoc nhap danh sach",
            );
        }

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_con_dong_loi_thi_khong_ghi_gi(): void
    {
        Student::create([
            'school_id' => $this->school->id,
            'student_code' => '002',
            'full_name' => 'Da Co',
            'date_of_birth' => '2008-01-01',
        ]);

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->import($this->admin, $this->school, [$this->row(2, '001'), $this->row(3, '002')]),
            'Dong trung ma phai chan ca tep',
        );

        $this->assertSame(1, Student::query()->count());
        $this->assertSame(0, $this->importedAccounts());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_dong_co_loi_dinh_dang_thi_bi_chan(): void
    {
        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->import($this->admin, $this->school, [$this->row(2, '001', '12A1', ['Thiếu họ tên.'])]),
            'Dong loi dinh dang phai chan ca tep',
        );

        $this->assertSame(0, Student::query()->count());
    }

    public function test_tep_khong_co_dong_nao_thi_bi_tu_choi(): void
    {
        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->import($this->admin, $this->school, []),
            'Tep khong co dong nao phai bi tu choi',
        );

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_ghi_do_chung_thi_rollback_tat_ca(): void
    {
        $count = 0;

        Student::creating(function () use (&$count): void {
            if (++$count === 2) {
                throw new RuntimeException('Loi gia lap giua chung');
            }
        });

        $this->assertRaises(
            RuntimeException::class,
            fn () => $this->service->import($this->admin, $this->school, [$this->row(2, '001'), $this->row(3, '002'), $this->row(4, '003')]),
            'Loi giua chung phai duoc nem ra',
        );

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, $this->importedAccounts());
        $this->assertSame(0, ClassStudent::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }
}