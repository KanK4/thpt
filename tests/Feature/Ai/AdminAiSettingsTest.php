<?php

namespace Tests\Feature\Ai;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang bật và tắt Trợ lý AI của quản trị trường qua HTTP thật: quyền, hiển thị, bật, tắt, dữ liệu sai, menu.
 */
class AdminAiSettingsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
    }

    private function enabled(School $school): bool
    {
        return (new AiSettings())->isEnabled($school->id);
    }

    private function setSetting(School $school, string $value): void
    {
        Setting::create([
            'school_id' => $school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => $value,
        ]);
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
        $this->get(route('admin.ai.index'))->assertRedirect(route('login'));
        $this->post(route('admin.ai.update'), ['enabled' => 1])->assertRedirect(route('login'));
    }

    public function test_vai_tro_khac_admin_bi_403_ca_khi_xem_lan_khi_gui(): void
    {
        foreach ($this->nonAdminUsers() as $user) {
            $this->actingAs($user)->get(route('admin.ai.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.ai.update'), ['enabled' => 1])->assertForbidden();
        }

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_mac_dinh_tat_thi_hien_dang_tat_va_nut_bat(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.ai.index'))
            ->assertOk()
            ->assertViewIs('admin.ai.index')
            ->assertSee('Đang tắt')
            ->assertSee('Bật Trợ lý AI')
            ->assertSee('name="enabled" value="1"', false);
    }

    public function test_dang_bat_thi_hien_dang_bat_va_nut_tat(): void
    {
        $this->setSetting($this->school, '1');

        $this->actingAs($this->admin)
            ->get(route('admin.ai.index'))
            ->assertOk()
            ->assertSee('Đang bật')
            ->assertSee('Tắt Trợ lý AI')
            ->assertSee('name="enabled" value="0"', false);
    }

    public function test_admin_bat_ai_va_ghi_nhat_ky(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.ai.update'), ['enabled' => 1])
            ->assertRedirect(route('admin.ai.index'))
            ->assertSessionHas('status', 'Đã bật Trợ lý AI.');

        $this->assertTrue($this->enabled($this->school));

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::AiEnabled->value, $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
    }

    public function test_admin_tat_ai_va_ghi_nhat_ky(): void
    {
        $this->setSetting($this->school, '1');

        $this->actingAs($this->admin)
            ->post(route('admin.ai.update'), ['enabled' => 0])
            ->assertRedirect(route('admin.ai.index'))
            ->assertSessionHas('status', 'Đã tắt Trợ lý AI.');

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(ActivityAction::AiDisabled->value, ActivityLog::query()->sole()->action);
    }

    public function test_dat_lai_cung_gia_tri_thi_khong_ghi_them_nhat_ky(): void
    {
        $this->actingAs($this->admin)->post(route('admin.ai.update'), ['enabled' => 0]);

        $this->assertFalse($this->enabled($this->school));
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_thieu_hoac_sai_gia_tri_thi_bao_loi_va_giu_nguyen(): void
    {
        $this->setSetting($this->school, '1');

        $this->actingAs($this->admin)->post(route('admin.ai.update'), [])->assertSessionHasErrors('enabled');
        $this->actingAs($this->admin)->post(route('admin.ai.update'), ['enabled' => 'abc'])->assertSessionHasErrors('enabled');

        $this->assertTrue($this->enabled($this->school));
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_chi_doi_duoc_ai_cua_truong_minh(): void
    {
        $other = School::factory()->create();
        $this->setSetting($other, '1');

        $this->actingAs($this->admin)->post(route('admin.ai.update'), ['enabled' => 1]);

        $this->assertTrue($this->enabled($this->school));
        $this->assertSame('1', Setting::query()->where('school_id', $other->id)->sole()->setting_value);
        $this->assertSame(1, ActivityLog::query()->count());
    }

    public function test_menu_quan_tri_co_muc_tro_ly_ai(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.semesters.index'))
            ->assertOk()
            ->assertSee(route('admin.ai.index'), false);
    }
}