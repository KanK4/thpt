<?php

namespace Tests\Unit;

use App\Enums\ScoreAuditAction;
use PHPUnit\Framework\TestCase;

/**
 * Test thuần PHP: không khởi động Laravel, không chạm CSDL.
 */
class ScoreAuditActionTest extends TestCase
{
    public function test_gia_tri_khop_voi_chu_thich_cua_cot_action_trong_migration(): void
    {
        $values = array_map(static fn (ScoreAuditAction $case): string => $case->value, ScoreAuditAction::cases());

        sort($values);

        $this->assertSame(['created', 'deleted', 'published', 'unpublished', 'updated'], $values);
    }

    public function test_gia_tri_vua_cot_action_toi_da_20_ky_tu(): void
    {
        foreach (ScoreAuditAction::cases() as $case) {
            $this->assertLessThanOrEqual(20, strlen($case->value));
        }
    }

    public function test_moi_hanh_dong_co_nhan_tieng_viet(): void
    {
        foreach (ScoreAuditAction::cases() as $case) {
            $this->assertNotSame('', $case->label());
        }
    }
}
