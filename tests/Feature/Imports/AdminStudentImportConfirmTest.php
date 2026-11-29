<?php

namespace Tests\Feature\Imports;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Xác nhận ghi, trang kết quả, tải CSV mật khẩu (một lần), CSV mẫu qua HTTP thật.
 */
class AdminStudentImportConfirmTest extends TestCase
{
    use RefreshDatabase;

    private const DIR = 'imports/students';

    private const HEADER = 'ma_hoc_sinh,ho_ten,ngay_sinh,gioi_tinh,so_dien_thoai,lop';

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);
    }

    /** @param list<string> $lines */
    private function upload(array $lines): void
    {
        $file = UploadedFile::fake()->createWithContent('ds.csv', self::HEADER."\n".implode("\n", $lines)."\n");

        $this->actingAs($this->admin)->post(route('admin.students.import.store'), ['file' => $file]);
    }

    private function storedFiles(): int
    {
        return count(Storage::disk('local')->allFiles(self::DIR));
    }

    /** @return list<array<string, string>> danh sách tài khoản đã giải mã từ session */
    private function sessionCredentials(): array
    {
        return json_decode(Crypt::decryptString(session('student_import_result')), true);
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->post(route('admin.students.import.confirm'))->assertRedirect(route('login'));
        $this->get(route('admin.students.import.result'))->assertRedirect(route('login'));
        $this->get(route('admin.students.import.download'))->assertRedirect(route('login'));
        $this->get(route('admin.students.import.template'))->assertRedirect(route('login'));
    }

    public function test_vai_tro_khac_admin_bi_403_o_bon_route_moi(): void
    {
        $users = [
            User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
            User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->post(route('admin.students.import.confirm'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.students.import.result'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.students.import.download'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.students.import.template'))->assertForbidden();
        }

        $this->assertSame(0, Student::query()->count());
    }

    public function test_xac_nhan_ghi_hoc_sinh_tai_khoan_va_don_tep_tam(): void
    {
        $this->upload([
            '001,Nguyen Van A,15/03/2008,Nam,,12A1',
            '002,Tran Thi B,2008-07-01,Nu,0912345678,12A1',
        ]);

        $this->post(route('admin.students.import.confirm'))
            ->assertRedirect(route('admin.students.import.result'));

        $this->assertSame(2, Student::query()->count());
        $this->assertTrue(User::query()->where('username', 'HS001')->exists());
        $this->assertTrue(User::query()->where('username', 'PH002')->exists());
        $this->assertSame(0, $this->storedFiles());
        $this->assertNull(session('student_import_token'));
        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_mat_khau_trong_session_duoc_ma_hoa_va_khop_ban_bam(): void
    {
        $this->upload(['001,Nguyen Van A,15/03/2008,Nam,,12A1']);
        $this->post(route('admin.students.import.confirm'));

        $raw = session('student_import_result');
        $credentials = $this->sessionCredentials();
        $password = $credentials[0]['student_password'];

        $this->assertIsString($raw);
        $this->assertStringNotContainsString($password, $raw);
        $this->assertStringNotContainsString($credentials[0]['parent_password'], $raw);
        $this->assertTrue(Hash::check($password, User::query()->where('username', 'HS001')->value('password')));
    }

    public function test_con_dong_loi_thi_xac_nhan_khong_ghi_gi_va_giu_tep_tam(): void
    {
        $this->upload([
            '001,Nguyen Van A,15/03/2008,Nam,,12A1',
            '002,Tran Thi B,15/03/2008,Nu,,99Z',
        ]);

        $this->post(route('admin.students.import.confirm'))
            ->assertRedirect(route('admin.students.import.preview'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(1, $this->storedFiles());
        $this->assertNull(session('student_import_result'));
    }

    public function test_ma_bi_trung_sau_khi_xem_truoc_thi_xac_nhan_bi_chan(): void
    {
        $this->upload(['001,Nguyen Van A,15/03/2008,Nam,,12A1']);

        Student::create([
            'school_id' => $this->school->id,
            'student_code' => '001',
            'full_name' => 'Nguoi den truoc',
            'date_of_birth' => '2008-01-01',
        ]);

        $this->post(route('admin.students.import.confirm'))
            ->assertRedirect(route('admin.students.import.preview'))
            ->assertSessionHasErrors('file');

        $this->assertSame(1, Student::query()->count());
        $this->assertSame(0, User::query()->where('username', 'like', 'HS%')->count());
    }

    public function test_xac_nhan_khi_chua_tai_tep_thi_ve_trang_tai_len(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.students.import.confirm'))
            ->assertRedirect(route('admin.students.import.create'));

        $this->assertSame(0, Student::query()->count());
    }

    public function test_trang_ket_qua_hien_mat_khau_va_nut_tai(): void
    {
        $this->upload(['001,Nguyen Van A,15/03/2008,Nam,,12A1']);
        $this->post(route('admin.students.import.confirm'));

        $password = $this->sessionCredentials()[0]['student_password'];

        $this->get(route('admin.students.import.result'))
            ->assertOk()
            ->assertSee('Đã nhập 1 học sinh')
            ->assertSee('HS001')
            ->assertSee($password)
            ->assertSee(route('admin.students.import.download'), false);
    }

    public function test_vao_lai_trang_tai_len_thi_xoa_ket_qua(): void
    {
        $this->upload(['001,Nguyen Van A,15/03/2008,Nam,,12A1']);
        $this->post(route('admin.students.import.confirm'));

        $this->get(route('admin.students.import.create'))->assertOk();

        $this->get(route('admin.students.import.result'))
            ->assertRedirect(route('admin.students.import.create'));
    }

    public function test_csv_mat_khau_chi_tai_duoc_mot_lan(): void
    {
        $this->upload(['001,Nguyen Van A,15/03/2008,Nam,,12A1']);
        $this->post(route('admin.students.import.confirm'));

        $password = $this->sessionCredentials()[0]['student_password'];

        $response = $this->get(route('admin.students.import.download'));
        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString('tai-khoan-hoc-sinh', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('HS001', $content);
        $this->assertStringContainsString('PH001', $content);
        $this->assertStringContainsString($password, $content);

        $this->get(route('admin.students.import.download'))
            ->assertRedirect(route('admin.students.import.create'))
            ->assertSessionHasErrors('file');

        $this->get(route('admin.students.import.result'))
            ->assertRedirect(route('admin.students.import.create'));
    }

    public function test_csv_xuat_ra_chong_csv_injection(): void
    {
        $this->upload(['001,=cmd|calc,15/03/2008,Nam,,12A1']);
        $this->post(route('admin.students.import.confirm'));

        $content = $this->get(route('admin.students.import.download'))->streamedContent();

        $this->assertStringContainsString("'=cmd|calc", $content);
        $this->assertStringNotContainsString(',=cmd', $content);
    }

    public function test_csv_mau_tai_duoc_va_co_dung_cot(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.import.template'));

        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString('ma_hoc_sinh,ho_ten,ngay_sinh,gioi_tinh,so_dien_thoai,lop', $content);
        $this->assertStringContainsString('12A1', $content);
    }
}