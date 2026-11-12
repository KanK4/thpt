<?php

namespace Tests\Feature\Scores;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Services\Scores\SemesterResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Chọn học kỳ cho trang nhập điểm: danh sách theo năm học hiện tại, mặc định theo ngày.
 */
class SemesterResolverTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private Semester $hk2;

    private SemesterResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new SemesterResolver();
        $this->school = School::factory()->create();

        $oldYear = $this->year($this->school, '2025-2026', false);
        $this->semester($oldYear, 1, '2025-09-05', '2026-01-15');
        $this->semester($oldYear, 2, '2026-01-16', '2026-05-31');

        $year = $this->year($this->school, '2026-2027', true);
        $this->hk1 = $this->semester($year, 1, '2026-09-05', '2027-01-15');
        $this->hk2 = $this->semester($year, 2, '2027-01-25', '2027-05-31');
    }

    private function year(School $school, string $name, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => $name,
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => $current,
        ]);
    }

    private function semester(AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $year->school_id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    public function test_danh_sach_chi_gom_hoc_ky_cua_nam_hoc_hien_tai_cua_truong(): void
    {
        $otherSchool = School::factory()->create();
        $this->semester($this->year($otherSchool, '2026-2027', true), 1, '2026-09-05', '2027-01-15');

        $semesters = $this->resolver->forSchool($this->school->id);

        $this->assertSame([$this->hk1->id, $this->hk2->id], $semesters->pluck('id')->all());
    }

    public function test_mac_dinh_la_hoc_ky_dang_dien_ra_theo_ngay(): void
    {
        $semesters = $this->resolver->forSchool($this->school->id);

        $this->assertTrue($this->resolver->pick($semesters, null, Carbon::parse('2026-11-12'))->is($this->hk1));
        $this->assertTrue($this->resolver->pick($semesters, null, Carbon::parse('2027-03-01'))->is($this->hk2));
    }

    public function test_ngay_nam_giua_hai_hoc_ky_lay_hoc_ky_chua_khoa_co_so_lon_nhat(): void
    {
        $semesters = $this->resolver->forSchool($this->school->id);

        $picked = $this->resolver->pick($semesters, null, Carbon::parse('2027-01-20'));

        $this->assertTrue($picked->is($this->hk2));
    }

    public function test_hoc_ky_cuoi_da_khoa_thi_lay_hoc_ky_chua_khoa_con_lai(): void
    {
        $this->hk2->forceFill(['grades_locked_at' => now()])->save();
        $semesters = $this->resolver->forSchool($this->school->id);

        $picked = $this->resolver->pick($semesters, null, Carbon::parse('2027-01-20'));

        $this->assertTrue($picked->is($this->hk1));
    }

    public function test_khoa_het_thi_lay_hoc_ky_so_lon_nhat_de_xem(): void
    {
        $this->hk1->forceFill(['grades_locked_at' => now()])->save();
        $this->hk2->forceFill(['grades_locked_at' => now()])->save();
        $semesters = $this->resolver->forSchool($this->school->id);

        $picked = $this->resolver->pick($semesters, null, Carbon::parse('2027-01-20'));

        $this->assertTrue($picked->is($this->hk2));
    }

    public function test_hoc_ky_giao_vien_chon_trong_danh_sach_duoc_uu_tien(): void
    {
        $semesters = $this->resolver->forSchool($this->school->id);

        $picked = $this->resolver->pick($semesters, $this->hk2->id, Carbon::parse('2026-11-12'));

        $this->assertTrue($picked->is($this->hk2));
    }

    public function test_hoc_ky_chon_ngoai_danh_sach_bi_bo_qua(): void
    {
        $outside = Semester::query()->where('school_id', $this->school->id)->where('number', 1)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', false))->firstOrFail();
        $semesters = $this->resolver->forSchool($this->school->id);

        $picked = $this->resolver->pick($semesters, $outside->id, Carbon::parse('2026-11-12'));

        $this->assertTrue($picked->is($this->hk1));
    }

    public function test_truong_chua_co_hoc_ky_thi_tra_ve_null(): void
    {
        $empty = School::factory()->create();

        $this->assertNull($this->resolver->pick($this->resolver->forSchool($empty->id)));
    }
}
