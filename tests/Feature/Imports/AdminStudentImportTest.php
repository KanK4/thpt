<?php

namespace Tests\Feature\Imports;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Tải lên và xem trước danh sách học sinh qua HTTP thật: quyền, form, lưu tệp tạm, báo lỗi từng dòng, lỗi cả tệp.
 */
class AdminStudentImportTest extends TestCase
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
    private function csv(array $lines, string $header = self::HEADER): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('ds.csv', $header."\n".implode("\n", $lines)."\n");
    }

    private function storedFiles(): int
    {
        return count(Storage::disk('local')->allFiles(self::DIR));
    }

    /** @return array<string, User> */
    private function nonAdminUsers(): array
    {
        return [
            'giao vien' => User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            'hoc sinh' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
            'phu huynh' => User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
        ];
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('admin.students.import.create'))->assertRedirect(route('login'));
        $this->post(route('admin.students.import.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.students.import.preview'))->assertRedirect(route('login'));
    }

    public function test_vai_tro_khac_admin_bi_403_o_ca_ba_route(): void
    {
        foreach ($this->nonAdminUsers() as $user) {
            $this->actingAs($user)->get(route('admin.students.import.create'))->assertForbidden();
            $this->actingAs($user)
                ->post(route('admin.students.import.store'), ['file' => $this->csv(['001,Nguyen Van A,15/03/2008,Nam,,12A1'])])
                ->assertForbidden();
            $this->actingAs($user)->get(route('admin.students.import.preview'))->assertForbidden();
        }

        $this->assertSame(0, $this->storedFiles());
    }

    public function test_admin_thay_form_tai_len(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.students.import.create'))
            ->assertOk()
            ->assertViewIs('admin.students.import')
            ->assertSee('method="POST" action="'.route('admin.students.import.store').'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="file"', false)
            ->assertDontSee('Kết quả kiểm tra');
    }

    public function test_tai_len_hop_le_luu_tep_tam_va_chuyen_sang_xem_truoc(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.students.import.store'), ['file' => $this->csv(['001,Nguyen Van A,15/03/2008,Nam,,12A1'])])
            ->assertRedirect(route('admin.students.import.preview'))
            ->assertSessionHas('student_import_token');

        $this->assertSame(1, $this->storedFiles());
    }

    public function test_xem_truoc_hop_le_hien_tong_so_va_khong_ghi_csdl(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv([
                '001,Nguyen Van A,15/03/2008,Nam,,12A1',
                '002,Tran Thi B,2008-07-01,Nu,0912345678,12A1',
            ]),
        ]);

        $this->get(route('admin.students.import.preview'))
            ->assertOk()
            ->assertViewIs('admin.students.import')
            ->assertSee('Tổng số dòng: 2')
            ->assertSee('Hợp lệ: 2')
            ->assertSee('Có lỗi: 0')
            ->assertSee('Nguyen Van A')
            ->assertSee('15/03/2008')
            ->assertSee('Tệp hợp lệ.');

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(1, User::query()->where('school_id', $this->school->id)->where('role', 'admin')->count());
        $this->assertSame(0, User::query()->where('username', 'like', 'HS%')->count());
    }

    public function test_xem_truoc_bao_loi_tung_dong_va_khong_cho_coi_la_hop_le(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv([
                '001,Nguyen Van A,15/03/2008,Nam,,12A1',
                '002,Tran Thi B,15/03/2008,Nu,,99Z',
            ]),
        ]);

        $this->get(route('admin.students.import.preview'))
            ->assertOk()
            ->assertSee('Hợp lệ: 1')
            ->assertSee('Có lỗi: 1')
            ->assertSee('Lớp 99Z không có trong năm học hiện tại')
            ->assertSee('Hãy sửa các dòng lỗi')
            ->assertDontSee('Tệp hợp lệ.');

        $this->assertSame(0, Student::query()->count());
    }

    public function test_xem_truoc_bao_ma_trung_trong_tep(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv([
                '001,Nguyen Van A,15/03/2008,Nam,,12A1',
                '001,Tran Thi B,15/03/2008,Nu,,12A1',
            ]),
        ]);

        $this->get(route('admin.students.import.preview'))
            ->assertOk()
            ->assertSee('trùng với dòng 2 trong tệp');
    }

    public function test_tep_thieu_cot_bat_buoc_bi_tu_choi_va_khong_luu_tep(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.students.import.store'), [
                'file' => $this->csv(['001,Nguyen Van A'], 'ma_hoc_sinh,ho_ten'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->storedFiles());
        $this->assertNull(session('student_import_token'));
    }

    public function test_thieu_tep_hoac_sai_loai_tep_thi_bao_loi(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [])->assertSessionHasErrors('file');

        $pdf = UploadedFile::fake()->createWithContent('ds.pdf', "%PDF-1.4\n%fake\n");
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), ['file' => $pdf])->assertSessionHasErrors('file');

        $this->assertSame(0, $this->storedFiles());
    }

    public function test_tep_qua_dung_luong_bi_tu_choi(): void
    {
        config(['import.students.max_file_kb' => 1]);

        $big = UploadedFile::fake()->createWithContent('ds.csv', str_repeat("a,b,c,d\n", 400));

        $this->actingAs($this->admin)->post(route('admin.students.import.store'), ['file' => $big])->assertSessionHasErrors('file');

        $this->assertSame(0, $this->storedFiles());
    }

    public function test_tep_qua_nhieu_dong_bi_tu_choi(): void
    {
        config(['import.students.max_rows' => 1]);

        $this->actingAs($this->admin)
            ->post(route('admin.students.import.store'), [
                'file' => $this->csv([
                    '001,Nguyen Van A,15/03/2008,Nam,,12A1',
                    '002,Tran Thi B,15/03/2008,Nu,,12A1',
                ]),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->storedFiles());
    }

    public function test_xem_truoc_khi_chua_tai_len_thi_quay_ve_trang_tai_len(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.students.import.preview'))
            ->assertRedirect(route('admin.students.import.create'));
    }

    public function test_tep_tam_mat_thi_bao_loi_va_quay_ve_trang_tai_len(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['student_import_token' => (string) Str::uuid()])
            ->get(route('admin.students.import.preview'))
            ->assertRedirect(route('admin.students.import.create'))
            ->assertSessionHasErrors('file');
    }

    public function test_truong_chua_co_nam_hoc_hien_tai_thi_bao_loi_va_don_tep_tam(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv(['001,Nguyen Van A,15/03/2008,Nam,,12A1']),
        ]);

        $this->assertSame(1, $this->storedFiles());

        AcademicYear::query()->update(['is_current' => false]);

        $this->get(route('admin.students.import.preview'))
            ->assertRedirect(route('admin.students.import.create'))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $this->storedFiles());
        $this->assertNull(session('student_import_token'));
    }

    public function test_tai_len_lai_thay_tep_cu(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv(['001,Nguyen Van A,15/03/2008,Nam,,12A1']),
        ]);
        $this->post(route('admin.students.import.store'), [
            'file' => $this->csv(['002,Tran Thi B,15/03/2008,Nu,,12A1']),
        ]);

        $this->assertSame(1, $this->storedFiles());

        $this->get(route('admin.students.import.preview'))
            ->assertOk()
            ->assertSee('Tran Thi B')
            ->assertDontSee('Nguyen Van A');
    }

    public function test_ten_hoc_sinh_chua_ky_tu_html_duoc_thoat(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => $this->csv(['001,<script>alert(1)</script>,15/03/2008,Nam,,12A1']),
        ]);

        $this->get(route('admin.students.import.preview'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_menu_quan_tri_co_muc_nhap_hoc_sinh(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.semesters.index'))
            ->assertOk()
            ->assertSee(route('admin.students.import.create'), false);
    }
}