<?php

namespace Tests\Feature\Ai;

use App\Models\School;
use App\Models\Setting;
use App\Services\Ai\AiSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Công tắc bật/tắt Trợ lý AI: mặc định tắt, dòng của trường ưu tiên hơn dòng chung.
 */
class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AiSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings = new AiSettings();
        $this->school = School::factory()->create();
    }

    private function setting(?int $schoolId, ?string $value): void
    {
        Setting::create([
            'school_id' => $schoolId,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => $value,
        ]);
    }

    public function test_chua_co_dong_nao_thi_tat(): void
    {
        $this->assertFalse($this->settings->isEnabled($this->school->id));
    }

    public function test_dong_chung_bat_thi_bat(): void
    {
        $this->setting(null, '1');

        $this->assertTrue($this->settings->isEnabled($this->school->id));
    }

    public function test_dong_cua_truong_tat_ghi_de_dong_chung_bat(): void
    {
        $this->setting(null, '1');
        $this->setting($this->school->id, '0');

        $this->assertFalse($this->settings->isEnabled($this->school->id));
    }

    public function test_dong_cua_truong_bat_ghi_de_dong_chung_tat(): void
    {
        $this->setting(null, '0');
        $this->setting($this->school->id, '1');

        $this->assertTrue($this->settings->isEnabled($this->school->id));
    }

    public function test_dong_cua_truong_khac_khong_anh_huong(): void
    {
        $other = School::factory()->create();
        $this->setting($other->id, '1');

        $this->assertFalse($this->settings->isEnabled($this->school->id));
        $this->assertTrue($this->settings->isEnabled($other->id));
    }

    public function test_gia_tri_la_hoac_rong_thi_tat(): void
    {
        $this->setting($this->school->id, 'abc');
        $this->assertFalse($this->settings->isEnabled($this->school->id));

        Setting::query()->delete();
        $this->setting($this->school->id, null);
        $this->assertFalse($this->settings->isEnabled($this->school->id));
    }
}