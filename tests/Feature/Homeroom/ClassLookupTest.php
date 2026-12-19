<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AcademicRating;
use App\Enums\ConductLevel;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Homeroom\ClassLookupCriteria;
use App\Services\Homeroom\ClassLookupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/** Bộ lọc tra cứu lớp chủ nhiệm (nhóm G2a): lọc sạch giá trị, so sánh điều kiện. Chỉ dùng dòng ma trận giả, không gọi AI. */
class ClassLookupTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function subjects(): array
    {
        return [1 => 'Toán', 2 => 'Ngữ văn', 3 => 'Hóa học'];
    }

    /** @return array<string, mixed> */
    private function row(): array
    {
        return [
            'cells' => [
                1 => ['average' => '4.5', 'provisional' => false, 'below' => true],
                2 => ['average' => '8.0', 'provisional' => false, 'below' => false],
            ],
            'comments' => [],
            'overall' => '6.2',
            'provisional' => false,
            'rating' => AcademicRating::Dat,
        ];
    }

    public function test_from_array_loc_sach_gia_tri_la(): void
    {
        $criteria = ClassLookupCriteria::fromArray([
            'subject' => '99', 'op' => 'lt', 'value' => '5',
            'rating' => 'gioi', 'conduct' => 'xau', 'below_any' => 'abc', 'declined' => 'x',
        ], $this->subjects());

        $this->assertTrue($criteria->isEmpty());
        $this->assertSame([], $criteria->toQuery());
    }

    public function test_dieu_kien_mon_thieu_mot_phan_thi_bo_ca_ba(): void
    {
        $this->assertTrue(ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'lt'], $this->subjects())->isEmpty());
        $this->assertTrue(ClassLookupCriteria::fromArray(['subject' => 1, 'value' => '5'], $this->subjects())->isEmpty());
        $this->assertTrue(ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'lt', 'value' => '11'], $this->subjects())->isEmpty());
        $this->assertTrue(ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'DROP TABLE', 'value' => '5'], $this->subjects())->isEmpty());
    }

    public function test_doc_dau_phay_so_va_to_query(): void
    {
        $criteria = ClassLookupCriteria::fromArray([
            'subject' => '1', 'op' => 'lt', 'value' => '5,5',
            'rating' => 'kha', 'conduct' => 'none', 'below_any' => '1', 'declined' => true,
        ], $this->subjects());

        $this->assertSame(1, $criteria->subjectId);
        $this->assertSame(55, $criteria->tenths);
        $this->assertSame('5,5', $criteria->valueText());
        $this->assertSame(
            ['subject' => 1, 'op' => 'lt', 'value' => '5.5', 'rating' => 'kha', 'conduct' => 'none', 'below_any' => 1, 'declined' => 1],
            $criteria->toQuery(),
        );
        $this->assertSame(
            ['Toán dưới 5,5', 'Kết quả học tập: Khá', 'Rèn luyện: chưa đánh giá', 'Có ít nhất một môn dưới mức đạt', 'Có môn giảm điểm so với học kỳ trước'],
            $criteria->describe($this->subjects()),
        );
    }

    public function test_so_json_dang_float_duoc_chap_nhan(): void
    {
        $criteria = ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'gte', 'value' => 8.0], $this->subjects());

        $this->assertSame(80, $criteria->tenths);
        $this->assertSame('Toán từ 8,0 trở lên', $criteria->describe($this->subjects())[0]);
    }

    public function test_matches_theo_mon_dieu_kien_va_ranh_gioi(): void
    {
        $row = $this->row();
        $lt5 = ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'lt', 'value' => '5'], $this->subjects());
        $lt45 = ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'lt', 'value' => '4.5'], $this->subjects());
        $gte45 = ClassLookupCriteria::fromArray(['subject' => 1, 'op' => 'gte', 'value' => '4.5'], $this->subjects());
        $van = ClassLookupCriteria::fromArray(['subject' => 2, 'op' => 'lt', 'value' => '5'], $this->subjects());
        $hoa = ClassLookupCriteria::fromArray(['subject' => 3, 'op' => 'lt', 'value' => '9'], $this->subjects());

        $this->assertTrue(ClassLookupService::matches($row, 0, null, $lt5));
        $this->assertFalse(ClassLookupService::matches($row, 0, null, $lt45));
        $this->assertTrue(ClassLookupService::matches($row, 0, null, $gte45));
        $this->assertFalse(ClassLookupService::matches($row, 0, null, $van));
        $this->assertFalse(ClassLookupService::matches($row, 0, null, $hoa), 'Chưa có điểm công bố của môn thì không khớp.');
    }

    public function test_matches_xep_loai_ren_luyen_mon_duoi_va_giam_diem(): void
    {
        $row = $this->row();
        $s = $this->subjects();

        $this->assertTrue(ClassLookupService::matches($row, 0, null, ClassLookupCriteria::fromArray(['rating' => 'dat'], $s)));
        $this->assertFalse(ClassLookupService::matches($row, 0, null, ClassLookupCriteria::fromArray(['rating' => 'tot'], $s)));

        $none = ClassLookupCriteria::fromArray(['conduct' => 'none'], $s);
        $tot = ClassLookupCriteria::fromArray(['conduct' => 'tot'], $s);
        $this->assertTrue(ClassLookupService::matches($row, 0, null, $none));
        $this->assertFalse(ClassLookupService::matches($row, 0, ConductLevel::Tot, $none));
        $this->assertTrue(ClassLookupService::matches($row, 0, ConductLevel::Tot, $tot));
        $this->assertFalse(ClassLookupService::matches($row, 0, ConductLevel::Kha, $tot));

        $below = ClassLookupCriteria::fromArray(['below_any' => '1'], $s);
        $this->assertTrue(ClassLookupService::matches($row, 0, null, $below));
        $row['cells'][1]['below'] = false;
        $this->assertFalse(ClassLookupService::matches($row, 0, null, $below));

        $declined = ClassLookupCriteria::fromArray(['declined' => '1'], $s);
        $this->assertFalse(ClassLookupService::matches($row, 0, null, $declined));
        $this->assertTrue(ClassLookupService::matches($row, 2, null, $declined));
    }

    public function test_cac_dieu_kien_ket_hop_bang_va(): void
    {
        $row = $this->row();
        $both = ClassLookupCriteria::fromArray(
            ['subject' => 1, 'op' => 'lt', 'value' => '5', 'conduct' => 'tot'],
            $this->subjects(),
        );

        $this->assertTrue(ClassLookupService::matches($row, 0, ConductLevel::Tot, $both));
        $this->assertFalse(ClassLookupService::matches($row, 0, ConductLevel::Kha, $both));
    }

    public function test_search_hoc_ky_khac_nam_hoc_thi_bao_loi(): void
    {
        $school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $other = AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $old = Semester::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $other->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);
        $class = SchoolClass::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);

        $this->expectException(InvalidArgumentException::class);

        (new ClassLookupService())->search($class, $old, new ClassLookupCriteria());
    }
}
