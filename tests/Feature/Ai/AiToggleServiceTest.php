<?php

namespace Tests\Feature\Ai;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Ai\AiToggleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

/**
 * Bật/tắt Trợ lý AI của trường: quyền, dòng settings, nhật ký chỉ khi giá trị đổi.
 */
class AiToggleServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private AiToggleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AiToggleService();
        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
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

    private function enabled(School $school): bool
    {
        return (new AiSettings())->isEnabled($school->id);
    }

    public function test_admin_bat_ai_thi_luu_dong_cua_truong_va_ghi_nhat_ky(): void
    {
        $this->service->setEnabled($this->admin, $this->school, true);

        $this->assertTrue($this->enabled($this->school));
        $this->assertSame('1', Setting::query()->where('school_id', $this->school->id)->sole()->setting_value);

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::AiEnabled->value, $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($this->school->id, $log->school_id);
        $this->assertSame('school', $log->subject_type);
        $this->assertSame($this->school->id, $log->subject_id);
        $this->assertTrue($log->details['enabled']);
    }

    public function test_admin_tat_ai_thi_dong_chuyen_ve_0_va_ghi_nhat_ky_tat(): void
    {
        $this->service->setEnabled($this->admin, $this->school, true);
        $this->service->setEnabled($this->admin, $this->school, false);

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(1, Setting::query()->count());
        $this->assertSame(
            [ActivityAction::AiEnabled->value, ActivityAction::AiDisabled->value],
            ActivityLog::query()->orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_dat_lai_cung_gia_tri_thi_khong_ghi_them_nhat_ky(): void
    {
        $this->service->setEnabled($this->admin, $this->school, true);
        $this->service->setEnabled($this->admin, $this->school, true);

        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_tat_khi_chua_co_dong_nao_thi_tao_dong_0_va_khong_ghi_nhat_ky(): void
    {
        $this->service->setEnabled($this->admin, $this->school, false);

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame('0', Setting::query()->sole()->setting_value);
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_tat_ghi_de_dong_chung_dang_bat_va_ghi_nhat_ky(): void
    {
        Setting::create(['school_id' => null, 'setting_key' => config('ai.enabled_key'), 'setting_value' => '1']);

        $this->service->setEnabled($this->admin, $this->school, false);

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(ActivityAction::AiDisabled->value, ActivityLog::query()->sole()->action);
        $this->assertSame('1', Setting::query()->whereNull('school_id')->sole()->setting_value);
    }

    public function test_nguoi_khong_co_quyen_khong_bat_duoc(): void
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
                fn () => $this->service->setEnabled($user, $this->school, true),
                "{$who} khong duoc bat AI",
            );
        }

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(0, Setting::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_bat_ai_cua_truong_nay_khong_anh_huong_truong_khac(): void
    {
        $other = School::factory()->create();

        $this->service->setEnabled($this->admin, $this->school, true);

        $this->assertTrue($this->enabled($this->school));
        $this->assertFalse($this->enabled($other));
    }
}