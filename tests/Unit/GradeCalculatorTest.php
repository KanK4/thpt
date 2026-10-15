<?php

namespace Tests\Unit;

use App\Services\Grading\GradeCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Test thuần PHP: không khởi động Laravel, không chạm CSDL.
 * Đọc đúng file config/grading.php thật. Các đáp án đều TÍNH TAY.
 */
class GradeCalculatorTest extends TestCase
{
    private GradeCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new GradeCalculator(require __DIR__ . '/../../config/grading.php');
    }

    public function test_so_cot_diem_thuong_xuyen_theo_so_tiet(): void
    {
        $this->assertSame(2, $this->calc->regularCount(35));
        $this->assertSame(3, $this->calc->regularCount(36));
        $this->assertSame(3, $this->calc->regularCount(52));
        $this->assertSame(3, $this->calc->regularCount(70));
        $this->assertSame(4, $this->calc->regularCount(71));
        $this->assertSame(4, $this->calc->regularCount(105));
    }

    public function test_dtb_mon_hoc_ky(): void
    {
        // TX 8,7,9,6 = 30; GK 7,5 x2 = 15; CK 8,5 x3 = 25,5; tổng 70,5; chia (4+5) = 7,8333 -> 7,8
        $this->assertSame('7.8', $this->calc->semesterAverage(['8', '7', '9', '6'], '7.5', '8.5'));
    }

    public function test_lam_tron_nua_len_khong_bi_sai_so(): void
    {
        // TX 8 x5 = 40; GK 8,5 x2 = 17; CK 8,5 x3 = 25,5; tổng 82,5; chia (5+5) = 8,25 -> phải ra 8,3
        $this->assertSame('8.3', $this->calc->semesterAverage(['8', '8', '8', '8', '8'], '8.5', '8.5'));
    }

    public function test_dtb_ca_nam(): void
    {
        // (8,4 + 7,9 x 2) / 3 = 24,2 / 3 = 8,0667 -> 8,1
        $this->assertSame('8.1', $this->calc->yearAverage('8.4', '7.9'));
        // (7,0 + 8,0 x 2) / 3 = 23 / 3 = 7,6667 -> 7,7
        $this->assertSame('7.7', $this->calc->yearAverage('7.0', '8.0'));
    }

    public function test_thieu_diem_thi_dtb_chinh_thuc_la_null(): void
    {
        $this->assertNull($this->calc->semesterAverage(['8', '7'], '7.5', null));
        $this->assertNull($this->calc->semesterAverage(['8', '7'], null, '8'));
        $this->assertNull($this->calc->semesterAverage([], '7.5', '8'));
        $this->assertNull($this->calc->yearAverage('8.0', null));
    }

    public function test_chua_du_cot_thuong_xuyen_thi_khong_tinh_chinh_thuc(): void
    {
        $this->assertNull($this->calc->semesterAverage(['8', '7'], '7.5', '8', 3));
        $this->assertNotNull($this->calc->semesterAverage(['8', '7', '9'], '7.5', '8', 3));
    }

    public function test_dtb_tam_tinh_dung_cac_diem_da_co(): void
    {
        // TX 8,7 = 15; GK 7,5 x2 = 15; tổng 30; chia (1+1+2) = 4 -> 7,5
        $this->assertSame('7.5', $this->calc->provisionalAverage(['8', '7'], '7.5', null));
        $this->assertNull($this->calc->provisionalAverage([], null, null));
        // Đủ điểm thì tạm tính bằng chính thức
        $this->assertSame(
            $this->calc->semesterAverage(['8', '7', '9', '6'], '7.5', '8.5'),
            $this->calc->provisionalAverage(['8', '7', '9', '6'], '7.5', '8.5'),
        );
    }

    public function test_dtb_chung_va_diem_to_hop(): void
    {
        // (8,4 + 7,6 + 7,8) / 3 = 23,8 / 3 = 7,9333 -> 7,9
        $this->assertSame('7.9', $this->calc->overallAverage(['8.4', '7.6', '7.8']));
        $this->assertNull($this->calc->overallAverage([]));
        $this->assertSame('23.8', $this->calc->combinationTotal(['8.4', '7.6', '7.8']));
    }

    public function test_chap_nhan_so_nguyen_va_so_thuc_nhung_ket_qua_van_chinh_xac(): void
    {
        $this->assertSame('7.5', $this->calc->semesterAverage([7, 8], 7.5, 7.5));
        $this->assertSame('10.0', $this->calc->overallAverage([10, '10.0']));
        $this->assertSame('0.0', $this->calc->overallAverage(['0']));
    }

    public function test_diem_ngoai_thang_hoac_sai_dinh_dang_bi_tu_choi(): void
    {
        foreach (['10.5', '11', '-1', 'abc', '7,5', ''] as $bad) {
            try {
                $this->calc->overallAverage([$bad]);
                $this->fail("Phải từ chối điểm \"$bad\".");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
