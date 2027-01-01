<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang Cá nhân của bốn vai trò qua HTTP thật: layout đúng vai trò, thông tin hồ sơ, form đổi mật khẩu.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
    }

    private function user(string $state, string $name): User
    {
        return User::factory()->{$state}()->create([
            'school_id' => $this->school->id,
            'full_name' => $name,
            'username' => 'tk_'.$state,
        ]);
    }

    private function profileOf(User $studentUser, ?User $guardian = null): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'parent_user_id' => $guardian?->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh Con',
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function formUrl(): string
    {
        return 'action="'.route('password.update').'"';
    }

    public function test_khach_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_thay_thong_tin_cua_minh_va_form_doi_mat_khau(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertViewIs('profile.show')
            ->assertSee('Menu chính')
            ->assertSee('Nguyen Van An')
            ->assertSee('tk_student')
            ->assertSee('HS001')
            ->assertSee($this->formUrl(), false)
            ->assertSee('name="current_password"', false);
    }

    public function test_moi_vai_tro_thay_nhom_thong_tin_them(): void
    {
        $student = $this->user('student', 'Nguyen Van An');
        $this->profileOf($student, $this->user('guardian', 'Tran Thi Mai'));
        $this->actingAs($student)->get(route('profile.show'))
            ->assertOk()->assertSee('Họ tên phụ huynh')->assertSee('Tran Thi Mai');

        $teacher = $this->user('teacher', 'Le Van Binh');
        Teacher::create(['school_id' => $this->school->id, 'user_id' => $teacher->id, 'teacher_code' => 'GV001', 'full_name' => 'Le Van Binh']);
        $this->actingAs($teacher)->get(route('profile.show'))
            ->assertOk()->assertSee('Môn giảng dạy')->assertSee('Chủ nhiệm lớp')->assertSee('Lớp đang dạy');

        $this->actingAs($this->user('admin', 'Quan Tri Vien'))->get(route('profile.show'))
            ->assertOk()->assertSee('Tên trường')->assertSee('Đăng nhập gần nhất');
    }

    public function test_phu_huynh_thay_ten_con(): void
    {
        $guardian = $this->user('guardian', 'Tran Thi Mai');
        $this->profileOf($this->user('student', 'Nguyen Van An'), $guardian);

        $this->actingAs($guardian)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Menu chính')
            ->assertSee('Tran Thi Mai')
            ->assertSee('Hoc sinh Con')
            ->assertSee($this->formUrl(), false);
    }

    public function test_giao_vien_thay_ma_giao_vien_tren_layout_giao_vien(): void
    {
        $user = $this->user('teacher', 'Le Van Binh');
        Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Le Van Binh',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Menu giáo viên')
            ->assertSee('GV001')
            ->assertSee($this->formUrl(), false);
    }

    public function test_admin_thay_trang_ca_nhan_tren_layout_quan_tri(): void
    {
        $user = $this->user('admin', 'Quan Tri Vien');

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Menu quản trị')
            ->assertSee('Quan Tri Vien')
            ->assertSee($this->formUrl(), false);
    }

    public function test_tai_khoan_hoc_sinh_khong_co_ho_so_bi_403(): void
    {
        $this->actingAs($this->user('student', 'Khong Ho So'))
            ->get(route('profile.show'))
            ->assertForbidden();
    }

    public function test_trang_doi_mat_khau_cu_chuyen_ve_trang_ca_nhan(): void
    {
        $this->actingAs($this->user('admin', 'Quan Tri Vien'))
            ->get('/password/change')
            ->assertRedirect(route('profile.show'));
    }

    public function test_doi_mat_khau_xong_quay_ve_trang_ca_nhan_va_hien_thong_bao(): void
    {
        $user = User::factory()->student()->create([
            'school_id' => $this->school->id,
            'password' => 'mat-khau-cu',
        ]);
        $this->profileOf($user);

        $this->actingAs($user)
            ->put('/password/change', [
                'current_password' => 'mat-khau-cu',
                'password' => 'mat-khau-moi-123',
                'password_confirmation' => 'mat-khau-moi-123',
            ])
            ->assertRedirect(route('profile.show'));

        $this->get(route('profile.show'))->assertOk()->assertSee('Đã đổi mật khẩu.');
    }
        public function test_muc_ca_nhan_o_menu_trai_tro_toi_route_that_va_duoc_danh_dau(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);

        $content = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('profile.show'), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    public function test_menu_ten_o_goc_phai_co_lien_ket_doi_mat_khau_cho_ca_bon_vai_tro(): void
    {
        $student = $this->user('student', 'Nguyen Van An');
        $guardian = $this->user('guardian', 'Tran Thi Mai');
        $this->profileOf($student, $guardian);
        $users = [$student, $guardian, $this->user('teacher', 'Le Van Binh'), $this->user('admin', 'Quan Tri Vien')];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->get(route('profile.show'))
                ->assertOk()
                ->assertSee('<details', false)
                ->assertSee(route('profile.show').'#doi-mat-khau', false);
        }
    }

        public function test_hoc_sinh_thay_khung_ca_nhan_moi(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);

        $content = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('class="profile-layout"', $content);
        $this->assertStringContainsString('class="info-list"', $content);
        $this->assertStringContainsString('class="pw-form"', $content);
        $this->assertStringContainsString('aria-hidden="true">NA</span>', $content);
    }

        private function enrollInGrade(Student $student, int $grade): void
    {
        $year = \App\Models\AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $class = \App\Models\SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $grade.'A1',
            'grade_level' => $grade,
        ]);

        \App\Models\ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
        ]);
    }

    public function test_hoc_sinh_va_phu_huynh_thay_khoa_hoc_suy_ra_tu_lop_12(): void
    {
        $studentUser = $this->user('student', 'Nguyen Van An');
        $guardian = $this->user('guardian', 'Tran Thi Mai');
        $this->enrollInGrade($this->profileOf($studentUser, $guardian), 12);

        foreach ([$studentUser, $guardian] as $user) {
            $this->actingAs($user)
                ->get(route('profile.show'))
                ->assertOk()
                ->assertSee('Khóa học')
                ->assertSee('2024–2027');
        }
    }

    public function test_hoc_sinh_lop_10_thi_khoa_bat_dau_tu_nam_hoc_hien_tai(): void
    {
        $studentUser = $this->user('student', 'Nguyen Van An');
        $this->enrollInGrade($this->profileOf($studentUser), 10);

        $this->actingAs($studentUser)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('2026–2029');
    }

    public function test_chua_co_lop_thi_khong_hien_dong_khoa_hoc_va_giao_vien_khong_co(): void
    {
        $studentUser = $this->user('student', 'Nguyen Van An');
        $this->profileOf($studentUser);

        $this->actingAs($studentUser)->get(route('profile.show'))->assertOk()->assertDontSee('Khóa học');
        $this->actingAs($this->user('admin', 'Quan Tri Vien'))->get(route('profile.show'))->assertOk()->assertDontSee('Khóa học');
    }
}