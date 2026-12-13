<?php

namespace Tests\Feature\Notifications;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
- Trang Thông báo của bốn vai trò qua HTTP thật: layout đúng vai trò, câu "chưa có thông báo",
- chuông ở layout học sinh, mục "Thông báo" trong menu thả xuống của giáo viên và admin.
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

    /** @param list<int> $userIds */
    private function announce(string $title, array $userIds): Announcement
    {
        return (new AnnouncementService())->createForUsers(
            $this->school->id,
            null,
            AnnouncementType::General,
            $title,
            'Noi dung '.$title,
            null,
            $userIds,
        );
    }

    public function test_danh_sach_hien_thong_bao_chua_doc_kem_nut_danh_dau(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $announcement = $this->announce('Tin A', [$user->id]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Tin A')
            ->assertSee('Noi dung Tin A')
            ->assertSee('Chưa đọc')
            ->assertSee('Đánh dấu đã đọc')
            ->assertSee('action="'.route('notifications.read', $announcement).'"', false)
            ->assertDontSee('Chưa có thông báo nào.');
    }

    public function test_chi_thay_thong_bao_cua_chinh_minh(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $other = $this->user('teacher', 'Le Van Binh');
        $this->announce('Tin cua nguoi khac', [$other->id]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Tin cua nguoi khac')
            ->assertSee('Chưa có thông báo nào.');
    }

    public function test_danh_dau_da_doc_luu_thoi_diem_va_quay_ve_trang_thong_bao(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $announcement = $this->announce('Tin A', [$user->id]);

        $this->actingAs($user)
            ->post(route('notifications.read', $announcement))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Đã đánh dấu đã đọc.');

        $this->assertNotNull(AnnouncementRecipient::query()->sole()->read_at);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Đã đọc')
            ->assertSee('Đã đánh dấu đã đọc.')
            ->assertDontSee('Đánh dấu đã đọc</button>', false);
    }

    public function test_khong_phai_nguoi_nhan_thi_khong_danh_dau_duoc(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $other = $this->user('teacher', 'Le Van Binh');
        $announcement = $this->announce('Tin cua nguoi khac', [$other->id]);

        $this->actingAs($user)->post(route('notifications.read', $announcement))->assertForbidden();

        $this->assertNull(AnnouncementRecipient::query()->sole()->read_at);
    }

    public function test_khach_khong_danh_dau_duoc(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $announcement = $this->announce('Tin A', [$user->id]);

        $this->post(route('notifications.read', $announcement))->assertRedirect(route('login'));
    }

    public function test_chuong_hien_so_chua_doc_that_va_giao_vien_cung_thay_danh_sach(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $student = $this->profileOf($user);
        $this->announce('Tin A', [$user->id]);
        $this->announce('Tin B', [$user->id]);

        $this->actingAs($user)
            ->get(route('student.dashboard', $student))
            ->assertOk()
            ->assertSee('Thông báo, 2 chưa đọc');

        $teacher = $this->user('teacher', 'Le Van Binh');
        $this->announce('Tin cho giao vien', [$teacher->id]);

        $this->actingAs($teacher)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Tin cho giao vien')
            ->assertSee('Đánh dấu đã đọc');
    }

        public function test_danh_dau_tat_ca_chi_anh_huong_thong_bao_cua_minh(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $other = $this->user('teacher', 'Le Van Binh');
        $this->announce('Tin A', [$user->id, $other->id]);
        $this->announce('Tin B', [$user->id]);

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, AnnouncementRecipient::query()->where('user_id', $user->id)->whereNull('read_at')->count());
        $this->assertSame(1, AnnouncementRecipient::query()->where('user_id', $other->id)->whereNull('read_at')->count());
    }

    public function test_khach_khong_danh_dau_tat_ca_duoc(): void
    {
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_loc_chua_doc_an_tin_da_doc(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $first = $this->announce('Tin A', [$user->id]);
        $this->announce('Tin B', [$user->id]);
        (new AnnouncementService())->markRead($user, $first);

        $this->actingAs($user)
            ->get(route('notifications.index', ['loc' => 'chua-doc']))
            ->assertOk()
            ->assertSee('Tin B')
            ->assertDontSee('Tin A');
    }

    public function test_thong_bao_bai_tap_co_nut_xem_lich(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        (new AnnouncementService())->createForUsers($this->school->id, null, AnnouncementType::Homework, 'Tin C', null, null, [$user->id]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Xem lịch bài tập');
    }

        public function test_danh_sach_thong_bao_hoc_sinh_nam_trong_khung_cuon_co_nhan(): void
    {
        $user = $this->user('student', 'Nguyen Van An');
        $this->profileOf($user);
        $this->announce('Tin A', [$user->id]);

        $content = $this->actingAs($user)->get(route('notifications.index'))->assertOk()->getContent();

        $this->assertStringContainsString('class="nt-scroll" role="region" aria-label="Danh sách thông báo" tabindex="0"', $content);
        $this->assertStringContainsString('Tin A', $content);
    }
}