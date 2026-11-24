<?php

namespace Tests\Feature\Notifications;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang Thông báo của bốn vai trò qua HTTP thật: layout đúng vai trò, câu "chưa có thông báo",
 * chuông ở layout học sinh, mục "Thông báo" trong menu thả xuống của giáo viên và admin.
 */
class NotificationPageTest extends TestCase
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

    public function test_khach_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_thay_trang_thong_bao_tren_layout_hoc_sinh(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewIs('notifications.index')
            ->assertSee('Menu chính')
            ->assertSee('Chưa có thông báo nào.');
    }

    public function test_phu_huynh_thay_trang_thong_bao_tren_layout_hoc_sinh(): void
    {
        $guardian = $this->user('guardian', 'Tran Thi Mai');
        $this->profileOf($this->user('student', 'Nguyen Van An'), $guardian);

        $this->actingAs($guardian)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Menu chính')
            ->assertSee('Chưa có thông báo nào.');
    }

    public function test_giao_vien_thay_trang_thong_bao_tren_layout_giao_vien(): void
    {
        $this->actingAs($this->user('teacher', 'Le Van Binh'))
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Menu giáo viên')
            ->assertSee('Chưa có thông báo nào.');
    }

    public function test_admin_thay_trang_thong_bao_tren_layout_quan_tri(): void
    {
        $this->actingAs($this->user('admin', 'Quan Tri Vien'))
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Menu quản trị')
            ->assertSee('Chưa có thông báo nào.');
    }

    public function test_tai_khoan_hoc_sinh_khong_co_ho_so_bi_403(): void
    {
        $this->actingAs($this->user('student', 'Khong Ho So'))
            ->get(route('notifications.index'))
            ->assertForbidden();
    }

    public function test_chuong_o_layout_hoc_sinh_la_lien_ket_toi_trang_thong_bao(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $student = $this->profileOf($user);

        $content = $this->actingAs($user)
            ->get(route('student.dashboard', $student))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a class="bell" href="'.preg_quote(route('notifications.index'), '/').'"/',
            $content,
        );
        $this->assertStringContainsString('Thông báo, 0 chưa đọc', $content);
    }

    public function test_chuong_duoc_danh_dau_khi_dang_o_trang_thong_bao(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);

        $content = $this->actingAs($user)->get(route('notifications.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<a class="bell" href="'.preg_quote(route('notifications.index'), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    public function test_menu_ten_cua_giao_vien_va_admin_co_muc_thong_bao(): void
    {
        foreach ([$this->user('teacher', 'Le Van Binh'), $this->user('admin', 'Quan Tri Vien')] as $user) {
            $this->actingAs($user)
                ->get(route('profile.show'))
                ->assertOk()
                ->assertSee('<a href="'.route('notifications.index').'">Thông báo</a>', false);
        }
    }
}