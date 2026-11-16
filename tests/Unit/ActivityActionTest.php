<?php

namespace Tests\Unit;

use App\Enums\ActivityAction;
use PHPUnit\Framework\TestCase;

/**
 * Test thuần PHP: không khởi động Laravel, không chạm CSDL.
 */
class ActivityActionTest extends TestCase
{
    public function test_gia_tri_vua_cot_action_toi_da_50_ky_tu(): void
    {
        foreach (ActivityAction::cases() as $case) {
            $this->assertLessThanOrEqual(50, strlen($case->value));
        }
    }

    public function test_ten_hanh_dong_khoa_va_mo_khoa_hoc_ky(): void
    {
        $this->assertSame('semester.locked', ActivityAction::SemesterLocked->value);
        $this->assertSame('semester.unlocked', ActivityAction::SemesterUnlocked->value);
    }

    public function test_moi_hanh_dong_co_nhan_tieng_viet(): void
    {
        foreach (ActivityAction::cases() as $case) {
            $this->assertNotSame('', $case->label());
        }
    }
}
