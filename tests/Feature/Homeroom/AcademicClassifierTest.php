<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AcademicRating;
use App\Services\Homeroom\AcademicClassifier;
use Tests\TestCase;

class AcademicClassifierTest extends TestCase
{
    private function classify(array $averages, int $failed = 0): ?AcademicRating
    {
        return AcademicClassifier::fromConfig()->classify($averages, $failed);
    }

    public function test_du_ba_muc_theo_diem(): void
    {
        $this->assertSame(AcademicRating::Tot, $this->classify(['8.0', '8.0', '8.0', '8.0', '8.0', '8.0', '6.5']));
        $this->assertSame(AcademicRating::Kha, $this->classify(['8.0', '8.0', '8.0', '8.0', '8.0', '8.0', '6.4']));
        $this->assertSame(AcademicRating::Kha, $this->classify(['6.5', '6.5', '6.5', '6.5', '6.5', '6.5', '5.0']));
        $this->assertSame(AcademicRating::Dat, $this->classify(['6.5', '6.5', '6.5', '6.5', '6.5', '6.5', '4.9']));
        $this->assertSame(AcademicRating::Dat, $this->classify(['5.0', '5.0', '5.0', '5.0', '5.0', '5.0', '3.5']));
    }

    public function test_chua_dat_khi_co_mon_duoi_3_5_hoac_thieu_mon_dat(): void
    {
        $this->assertSame(AcademicRating::ChuaDat, $this->classify(['8.0', '8.0', '8.0', '8.0', '8.0', '8.0', '3.4']));
        $this->assertSame(AcademicRating::ChuaDat, $this->classify(['5.0', '5.0', '5.0', '5.0', '4.9', '4.9', '4.9']));
    }

    public function test_chua_du_so_mon_thi_khong_xep_loai(): void
    {
        $this->assertNull($this->classify(['9.0', '9.0', '9.0', '9.0', '9.0']));
        $this->assertNull($this->classify([]));
    }

    public function test_mon_nhan_xet_chua_dat_ha_bac_hoac_chua_dat(): void
    {
        $tot = ['8.0', '8.0', '8.0', '8.0', '8.0', '8.0'];

        $this->assertSame(AcademicRating::Tot, $this->classify($tot, 0));
        $this->assertSame(AcademicRating::Kha, $this->classify($tot, 1));
        $this->assertSame(AcademicRating::ChuaDat, $this->classify($tot, 2));
        $this->assertSame(AcademicRating::Dat, $this->classify(['5.0', '5.0', '5.0', '5.0', '5.0', '5.0'], 1));
    }
}