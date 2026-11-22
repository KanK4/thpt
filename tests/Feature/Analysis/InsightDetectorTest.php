<?php

namespace Tests\Feature\Analysis;

use App\Enums\InsightKind;
use App\Models\Semester;
use App\Services\Analysis\Insight;
use App\Services\Analysis\InsightDetector;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;
use LogicException;
use Tests\TestCase;

/**
 * Phát hiện môn cần quan tâm. Lớp thuần nên không dùng CSDL: SemesterReport dựng tay.
 * Ngưỡng mặc định trong config/grading.php: giảm 0,5; đạt 5,0; gần ngưỡng 0,5.
 */
class InsightDetectorTest extends TestCase
{
    private InsightDetector $detector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detector = InsightDetector::fromConfig();
    }

    /**
     * @param array<int, array{0: string, 1: string, 2?: bool}> $subjects id => [tên, ĐTB, tạm tính]
     */
    private function report(array $subjects): SemesterReport
    {
        $list = [];
        foreach ($subjects as $id => $row) {
            $list[] = new SubjectAverage($id, $row[0], $row[1], $row[2] ?? false);
        }

        return new SemesterReport(new Semester(), 12, $list, null, false);
    }

    /** @return list<InsightKind|null> loại cảnh báo của từng ĐTB, theo thứ tự truyền vào (không có thì null) */
    private function kindsFor(array $averages, ?SemesterReport $previous = null): array
    {
        $subjects = [];
        foreach ($averages as $index => $average) {
            $subjects[$index + 1] = ['Mon '.($index + 1), $average];
        }

        $found = [];
        foreach ($this->detector->detect($this->report($subjects), $previous) as $insight) {
            $found[$insight->subjectId] = $insight->kind;
        }

        return array_map(fn (int $id): ?InsightKind => $found[$id] ?? null, array_keys($subjects));
    }

    public function test_duoi_muc_dat_va_gan_muc_dat_theo_nguong(): void
    {
        $this->assertSame(
            [InsightKind::BelowPass, InsightKind::NearPass, InsightKind::NearPass, null],
            $this->kindsFor(['4.9', '5.0', '5.4', '5.5']),
        );
    }

    public function test_giam_tu_nguong_tro_len_moi_bi_canh_bao(): void
    {
        $previous = $this->report([1 => ['Mon 1', '8.0'], 2 => ['Mon 2', '8.0']]);

        $this->assertSame(
            [InsightKind::Declined, null],
            $this->kindsFor(['7.5', '7.6'], $previous),
        );
    }

    public function test_diem_tang_hoac_khong_doi_thi_khong_canh_bao(): void
    {
        $previous = $this->report([1 => ['Mon 1', '7.0'], 2 => ['Mon 2', '7.0']]);

        $this->assertSame([null, null], $this->kindsFor(['8.0', '7.0'], $previous));
    }

    public function test_mon_moi_khong_co_o_ky_truoc_thi_khong_bi_coi_la_giam(): void
    {
        $previous = $this->report([9 => ['Mon khac', '9.0']]);

        $this->assertSame([null], $this->kindsFor(['6.0'], $previous));
    }

    public function test_mon_vua_duoi_muc_dat_vua_giam_thi_chi_hien_duoi_muc_dat(): void
    {
        $previous = $this->report([1 => ['Mon 1', '7.0']]);

        $insights = $this->detector->detect($this->report([1 => ['Mon 1', '4.5']]), $previous);

        $this->assertCount(1, $insights);
        $this->assertSame(InsightKind::BelowPass, $insights[0]->kind);
    }

    public function test_sap_xep_theo_muc_uu_tien_roi_theo_ten_mon(): void
    {
        $previous = $this->report([2 => ['Mon B', '9.0']]);
        $current = $this->report([
            1 => ['Mon A', '5.2'],   // gần mức đạt
            2 => ['Mon B', '8.0'],   // giảm 1,0
            3 => ['Mon C', '4.0'],   // dưới mức đạt
            4 => ['Mon D', '3.0'],   // dưới mức đạt
        ]);

        $names = array_map(fn (Insight $i): string => $i->subjectName, $this->detector->detect($current, $previous));

        $this->assertSame(['Mon C', 'Mon D', 'Mon B', 'Mon A'], $names);
    }

    public function test_co_tam_tinh_thi_ghi_ro_trong_loi_nhan(): void
    {
        $insights = $this->detector->detect($this->report([1 => ['Mon 1', '4.5', true]]));

        $this->assertTrue($insights[0]->provisional);
        $this->assertStringContainsString('(tạm tính)', $insights[0]->message());
    }

    public function test_loi_nhan_dung_dau_phay_va_so_giam(): void
    {
        $previous = $this->report([1 => ['Mon 1', '8.3']]);

        $insights = $this->detector->detect($this->report([1 => ['Mon 1', '7.6']]), $previous);

        $this->assertSame(
            'Mon 1: điểm trung bình giảm 0,7 so với học kỳ trước (8,3 xuống 7,6).',
            $insights[0]->message(),
        );
    }

    public function test_khong_co_mon_nao_thi_khong_co_canh_bao(): void
    {
        $this->assertSame([], $this->detector->detect($this->report([])));
    }

    public function test_cau_hinh_nguong_sai_dinh_dang_thi_bao_loi(): void
    {
        $this->expectException(LogicException::class);

        new InsightDetector(['decline_threshold' => '0.5', 'pass_score' => '5', 'near_pass_margin' => '0.5']);
    }
}