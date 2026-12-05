<?php

namespace Tests\Feature\Scores;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Thẻ 11 nhóm 5: giao diện admin dùng bộ thiết kế chung, huy hiệu trạng thái học kỳ, thanh bước nhập học sinh.
 */
class AdminDesignViewTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'ma_hoc_sinh,ho_ten,ngay_sinh,gioi_tinh,so_dien_thoai,lop';

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        $current = $this->year('2026-2027', true);
        $this->semester($current, 1, '2026-09-05', '2027-01-15');
        $this->semester($current, 2, '2027-01-25', '2027-05-31');

        $old = $this->year('2025-2026', false);
        $this->semester($old, 1, '2025-09-05', '2026-01-15', true);

        SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $current->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);
    }

    private function year(string $name, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $current ? '2026-09-05' : '2025-09-05',
            'end_date' => $current ? '2027-05-31' : '2026-05-31',
            'is_current' => $current,
        ]);
    }

    private function semester(AcademicYear $year, int $number, string $start, string $end, bool $locked = false): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
            'grades_locked_at' => $locked ? now() : null,
        ]);
    }

    private function upload(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'ds.csv',
            self::HEADER."\n001,Nguyen Van A,15/03/2008,Nam,,12A1\n",
        );

        $this->actingAs($this->admin)->post(route('admin.students.import.store'), ['file' => $file]);
    }

    public function test_layout_admin_nap_design_css_truoc_teacher_css(): void
    {
        $content = $this->actingAs($this->admin)->get(route('admin.semesters.index'))->assertOk()->getContent();

        $design = strpos($content, 'css/design.css');

        $this->assertNotFalse($design);
        $this->assertLessThan(strpos($content, 'css/teacher.css'), $design);
    }

    public function test_dang_chay_chi_hien_mot_lan_du_nam_hoc_co_hai_hoc_ky(): void
    {
        $content = $this->actingAs($this->admin)->get(route('admin.semesters.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'Đang chạy'));
    }

    public function test_hoc_ky_hien_huy_hieu_da_khoa_va_dang_mo(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.semesters.index'))
            ->assertOk()
            ->assertSee('ds-badge ds-badge--bad">Đã khóa', false)
            ->assertSee('ds-badge ds-badge--ok">Đang mở', false);
    }

    public function test_trang_tai_len_dang_o_buoc_1(): void
    {
        $content = $this->actingAs($this->admin)->get(route('admin.students.import.create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-step="1"\s+aria-current="step"/', $content);
        $this->assertSame(1, substr_count($content, 'aria-current="step"'));
    }

    public function test_trang_xem_truoc_dang_o_buoc_2(): void
    {
        $this->upload();

        $content = $this->get(route('admin.students.import.preview'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-step="2"\s+aria-current="step"/', $content);
    }

    public function test_trang_ket_qua_dang_o_buoc_3(): void
    {
        $this->upload();
        $this->post(route('admin.students.import.confirm'));

        $content = $this->get(route('admin.students.import.result'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-step="3"\s+aria-current="step"/', $content);
    }
}