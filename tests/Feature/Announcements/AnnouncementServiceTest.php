<?php

namespace Tests\Feature\Announcements;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\School;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Hộp thư thông báo: tạo cho nhiều người nhận, đếm chưa đọc, danh sách, đánh dấu đã đọc.
 */
class AnnouncementServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $alice;

    private User $bob;

    private AnnouncementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AnnouncementService();
        $this->school = School::factory()->create();
        $this->alice = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->bob = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    /** @param list<int> $userIds */
    private function announce(string $title, array $userIds): Announcement
    {
        $announcement = $this->service->createForUsers(
            $this->school->id,
            null,
            AnnouncementType::General,
            $title,
            'Noi dung '.$title,
            null,
            $userIds,
        );

        $this->assertNotNull($announcement);

        return $announcement;
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_tao_mot_thong_bao_cho_nhieu_nguoi_nhan_va_bo_trung(): void
    {
        $announcement = $this->announce('A', [$this->alice->id, $this->bob->id, $this->alice->id]);

        $this->assertSame(1, Announcement::query()->count());
        $this->assertSame(2, AnnouncementRecipient::query()->where('announcement_id', $announcement->id)->count());
        $this->assertSame($this->school->id, $announcement->school_id);
        $this->assertSame(AnnouncementType::General, $announcement->fresh()->type);
    }

    public function test_khong_co_nguoi_nhan_thi_khong_tao_gi(): void
    {
        $result = $this->service->createForUsers($this->school->id, null, AnnouncementType::General, 'A', null, null, []);

        $this->assertNull($result);
        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, AnnouncementRecipient::query()->count());
    }

    public function test_dem_chua_doc_rieng_tung_nguoi(): void
    {
        $this->announce('A', [$this->alice->id, $this->bob->id]);
        $this->announce('B', [$this->alice->id]);

        $outsider = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->assertSame(2, $this->service->unreadCount($this->alice));
        $this->assertSame(1, $this->service->unreadCount($this->bob));
        $this->assertSame(0, $this->service->unreadCount($outsider));
    }

    public function test_danh_sach_moi_nhat_truoc_va_theo_gioi_han(): void
    {
        $this->announce('A', [$this->alice->id]);
        $this->announce('B', [$this->alice->id]);
        $this->announce('C', [$this->alice->id]);

        $items = $this->service->list($this->alice, 2);

        $this->assertSame(['C', 'B'], array_map(fn ($item): string => $item->title, $items));
        $this->assertSame('Noi dung C', $items[0]->body);
        $this->assertSame(AnnouncementType::General, $items[0]->type);
        $this->assertFalse($items[0]->isRead());
    }

    public function test_danh_sach_khong_lay_thong_bao_cua_nguoi_khac(): void
    {
        $this->announce('A', [$this->bob->id]);

        $this->assertSame([], $this->service->list($this->alice));
    }

    public function test_danh_dau_da_doc_chi_anh_huong_nguoi_do(): void
    {
        $announcement = $this->announce('A', [$this->alice->id, $this->bob->id]);

        $this->service->markRead($this->alice, $announcement);

        $this->assertSame(0, $this->service->unreadCount($this->alice));
        $this->assertSame(1, $this->service->unreadCount($this->bob));
        $this->assertTrue($this->service->list($this->alice)[0]->isRead());
        $this->assertFalse($this->service->list($this->bob)[0]->isRead());
    }

    public function test_doc_lan_hai_giu_nguyen_thoi_diem_doc_dau_tien(): void
    {
        $announcement = $this->announce('A', [$this->alice->id]);

        Carbon::setTestNow('2026-11-24 10:00:00');
        $this->service->markRead($this->alice, $announcement);

        Carbon::setTestNow('2026-11-24 11:00:00');
        $this->service->markRead($this->alice, $announcement);

        $readAt = AnnouncementRecipient::query()->sole()->read_at;

        $this->assertSame('2026-11-24 10:00:00', $readAt->format('Y-m-d H:i:s'));
    }

    public function test_nguoi_khong_phai_nguoi_nhan_thi_khong_danh_dau_duoc(): void
    {
        $announcement = $this->announce('A', [$this->bob->id]);

        $this->expectException(AuthorizationException::class);

        $this->service->markRead($this->alice, $announcement);
    }
}