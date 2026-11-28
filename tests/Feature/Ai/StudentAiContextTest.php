<?php

namespace Tests\Feature\Ai;

use App\Models\School;
use App\Models\Student;
use App\Services\Ai\StudentAiContext;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ngữ cảnh gửi cho Trợ lý AI: đủ số liệu đã công bố, không lộ định danh.
 */
class StudentAiContextTest extends TestCase
{
    use RefreshDatabase;

    private StudentAiContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = new StudentAiContext(new DashboardService(new StudentReportService()));
    }

    /** @param array<string, mixed> $override */
    private function sample(array $override = []): array
    {
        return array_replace([
            'has_data' => true,
            'student' => ['name' => 'Nguyen Van Binh', 'code' => 'HS001', 'class' => '12A2', 'initials' => 'NB'],
            'date' => 'Thứ Hai, 23/11/2026',
            'notifications' => 2,
            'semester' => ['id' => 1, 'label' => 'Học kỳ 1 · 2026-2027', 'provisional' => false],
            'kpis' => [
                ['label' => 'Điểm trung bình', 'value' => '7.9', 'icon' => 'chart', 'tile' => '', 'dir' => 'up', 'note' => 'Tăng 1,9 so với học kỳ trước'],
                ['label' => 'Môn cao nhất', 'value' => '9.0', 'icon' => 'trophy', 'tile' => 't-ok', 'dir' => 'up', 'note' => 'Mon VAN · Tăng 3,0 so với học kỳ trước'],
                ['label' => 'Môn thấp nhất', 'value' => null, 'icon' => 'warn', 'tile' => 't-am', 'dir' => null, 'note' => 'Chưa có dữ liệu'],
            ],
            'trend' => ['labels' => [['HK2', 'Lớp 11'], ['HK1', 'Lớp 12']], 'values' => [6.0, 7.9], 'goal' => 8.0, 'has_provisional' => false],
            'alerts' => [
                ['kind' => 'declined', 'level' => 'amber', 'label' => 'Điểm giảm', 'message' => 'Mon VAN: điểm trung bình giảm 1,0 so với học kỳ trước (9,0 xuống 8,0).', 'subject_id' => 2],
            ],
            'goals' => [
                ['goal_id' => 1, 'subject_id' => null, 'label' => 'Điểm trung bình', 'target' => '8.0', 'current' => '7.9', 'provisional' => false, 'reached' => false, 'percent' => 98, 'remaining' => '0,1'],
            ],
            'combinations' => [
                [
                    'combination_id' => 1, 'code' => 'A01', 'name' => 'Toan, Ly, Anh', 'source' => 'semester_1', 'source_label' => 'Học kỳ 1',
                    'parts' => [['subject_id' => 1, 'name' => 'Mon TOAN', 'average' => '7.9']],
                    'total' => null, 'max' => '30.0', 'missing' => ['Mon ANH'], 'provisional' => false, 'complete' => false,
                ],
            ],
            'today' => [
                ['entry_id' => 1, 'period' => 1, 'start' => '07:00', 'end' => '07:45', 'subject' => 'Mon TOAN', 'teacher' => 'Giao vien GV001', 'room' => 'A101', 'status' => 'cancelled', 'status_label' => 'Nghỉ', 'note' => 'Giao vien GV001 om'],
            ],
        ], $override);
    }

    public function test_van_ban_co_so_lieu_da_cong_bo_voi_dau_phay(): void
    {
        $text = $this->context->fromDashboard($this->sample());

        $this->assertStringContainsString('Ngày hôm nay: Thứ Hai, 23/11/2026.', $text);
        $this->assertStringContainsString('Học kỳ đang xem: Học kỳ 1 · 2026-2027.', $text);
        $this->assertStringContainsString('- Điểm trung bình: 7,9 (Tăng 1,9 so với học kỳ trước)', $text);
        $this->assertStringContainsString('- HK1 Lớp 12: 7,9', $text);
        $this->assertStringContainsString('[Điểm giảm] Mon VAN', $text);
        $this->assertStringNotContainsString('Môn thấp nhất', $text);
    }

    public function test_khong_lo_ho_ten_ma_hoc_sinh_lop_va_ten_giao_vien(): void
    {
        $text = $this->context->fromDashboard($this->sample());

        foreach (['Nguyen Van Binh', 'HS001', '12A2', 'Giao vien GV001'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_muc_tieu_va_to_hop(): void
    {
        $text = $this->context->fromDashboard($this->sample());

        $this->assertStringContainsString('- Điểm trung bình: mục tiêu 8,0, hiện tại 7,9; còn thiếu 0,1 điểm.', $text);
        $this->assertStringContainsString('- A01 (Toan, Ly, Anh, nguồn Học kỳ 1): chưa đủ điểm; Mon TOAN 7,9; thiếu điểm môn: Mon ANH.', $text);
    }

    public function test_tong_to_hop_khi_du_diem(): void
    {
        $combo = $this->sample()['combinations'][0];
        $combo['total'] = '16.9';
        $combo['missing'] = [];

        $text = $this->context->fromDashboard($this->sample(['combinations' => [$combo]]));

        $this->assertStringContainsString('tổng 16,9 / 30,0', $text);
    }

    public function test_lich_hom_nay_co_nhan_nghi_va_khong_co_ghi_chu(): void
    {
        $text = $this->context->fromDashboard($this->sample());

        $this->assertStringContainsString('- Tiết 1 (07:00–07:45): Mon TOAN, phòng A101 [Nghỉ]', $text);
        $this->assertStringNotContainsString(' om', $text);
    }

    public function test_cac_khoi_rong_co_cau_nhac_nhe(): void
    {
        $text = $this->context->fromDashboard($this->sample([
            'alerts' => [], 'goals' => [], 'combinations' => [], 'today' => [],
        ]));

        $this->assertStringContainsString('- Chưa có môn nào cần quan tâm.', $text);
        $this->assertStringContainsString('- Học sinh chưa đặt mục tiêu cho học kỳ này.', $text);
        $this->assertStringContainsString('- Học sinh chưa chọn tổ hợp nào.', $text);
        $this->assertStringContainsString('- Hôm nay không có tiết học.', $text);
    }

    public function test_chua_co_diem_cong_bo_thi_noi_ro_va_khong_co_so_lieu_diem(): void
    {
        $text = $this->context->fromDashboard($this->sample(['has_data' => false, 'semester' => null]));

        $this->assertStringContainsString('chưa có điểm nào được công bố', $text);
        $this->assertStringNotContainsString('Chỉ số chính', $text);
        $this->assertStringNotContainsString('Môn cần quan tâm', $text);
    }

    public function test_build_voi_hoc_sinh_that_chua_co_diem_khong_lo_ten(): void
    {
        $school = School::factory()->create();
        $student = Student::create([
            'school_id' => $school->id,
            'student_code' => 'HS777',
            'full_name' => 'Tran Thi Rieng Tu',
            'date_of_birth' => '2009-01-01',
        ]);

        $text = $this->context->build($student);

        $this->assertStringContainsString('chưa có điểm nào được công bố', $text);
        $this->assertStringNotContainsString('Tran Thi Rieng Tu', $text);
        $this->assertStringNotContainsString('HS777', $text);
    }
}