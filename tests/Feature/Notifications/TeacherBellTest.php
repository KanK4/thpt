<?php

namespace Tests\Feature\Notifications;

use App\Enums\AnnouncementType;
use App\Models\School;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Chuông thông báo trên đầu trang giáo viên và nút đánh dấu tất cả đã đọc. */
class TeacherBellTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
    }

    private function announce(string $title, User $user): void
    {
        (new AnnouncementService())->createForUsers(
            $this->school->id, null, AnnouncementType::General, $title, null, null, [$user->id],
        );
    }

    public function test_chuong_hien_so_chua_doc_cua_chinh_giao_vien(): void
    {
        $other = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $this->announce('Tin A', $this->teacher);
        $this->announce('Tin B', $this->teacher);
        $this->announce('Tin C', $other);

        $this->actingAs($this->teacher)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('class="tch-bell"', false)
            ->assertSee('Thông báo, 2 chưa đọc');
    }

    public function test_khong_co_tin_chua_doc_thi_khong_hien_huy_hieu(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Thông báo, 0 chưa đọc')
            ->assertDontSee('tch-bell-count', false)
            ->assertDontSee('Đánh dấu tất cả đã đọc');
    }

    public function test_giao_vien_danh_dau_tat_ca_da_doc(): void
    {
        $this->announce('Tin A', $this->teacher);

        $this->actingAs($this->teacher)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Đánh dấu tất cả đã đọc');

        $this->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));

        $this->assertSame(0, (new AnnouncementService())->unreadCount($this->teacher));
    }
}
