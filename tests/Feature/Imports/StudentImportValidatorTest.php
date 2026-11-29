<?php

namespace Tests\Feature\Imports;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Imports\StudentImportRow;
use App\Services\Imports\StudentImportValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Đối chiếu tệp nhập với CSDL: mã trùng, tên đăng nhập có sẵn, lớp ngoài năm học hiện tại, trường khác.
 */
class StudentImportValidatorTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private StudentImportValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new StudentImportValidator();
        $this->school = School::factory()->create();
        $this->year = $this->yearOf($this->school, '2026-2027', true);
        $this->class = $this->classOf($this->school, $this->year, '12A1');
    }

    private function yearOf(School $school, string $name, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => $name,
            'start_date' => $current ? '2026-09-05' : '2025-09-05',
            'end_date' => $current ? '2027-05-31' : '2026-05-31',
            'is_current' => $current,
        ]);
    }

    private function classOf(School $school, AcademicYear $year, string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    /** @param list<string> $errors */
    private function row(int $line, string $code = '001', string $class = '12A1', array $errors = []): StudentImportRow
    {
        return new StudentImportRow($line, $code, 'Nguyen Van A', '2008-03-15', 'Nam', null, $class, $errors);
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    public function test_tep_hop_le_thi_khong_co_loi_va_gan_dung_lop(): void
    {
        $report = $this->validator->validate($this->school->id, [
            $this->row(2, '001', '12A1'),
            $this->row(3, '002', '12a1'),
        ]);

        $this->assertTrue($report->isValid());
        $this->assertSame(2, $report->total());
        $this->assertSame(2, $report->validCount());
        $this->assertSame(0, $report->invalidCount());
        $this->assertSame($this->year->id, $report->academicYearId);
        $this->assertSame($this->class->id, $report->classIdFor(2));
        $this->assertSame($this->class->id, $report->classIdFor(3));
        $this->assertSame([], $report->errorsFor(2));
    }

    public function test_ma_trung_trong_tep_khong_phan_biet_hoa_thuong(): void
    {
        $report = $this->validator->validate($this->school->id, [
            $this->row(2, 'a01'),
            $this->row(3, 'B02'),
            $this->row(4, 'A01'),
        ]);

        $this->assertFalse($report->isValid());
        $this->assertSame([], $report->errorsFor(2));
        $this->assertSame([], $report->errorsFor(3));
        $this->assertSame(['Mã học sinh A01 trùng với dòng 2 trong tệp.'], $report->errorsFor(4));
        $this->assertSame(1, $report->invalidCount());
        $this->assertSame(2, $report->validCount());
    }

    public function test_ma_da_co_trong_truong_thi_bao_loi_nhung_truong_khac_thi_khong(): void
    {
        Student::create([
            'school_id' => $this->school->id,
            'student_code' => '001',
            'full_name' => 'Da Co',
            'date_of_birth' => '2008-01-01',
        ]);

        $other = School::factory()->create();
        Student::create([
            'school_id' => $other->id,
            'student_code' => '002',
            'full_name' => 'Truong Khac',
            'date_of_birth' => '2008-01-01',
        ]);

        $report = $this->validator->validate($this->school->id, [$this->row(2, '001'), $this->row(3, '002')]);

        $this->assertSame(['Mã học sinh 001 đã có trong trường.'], $report->errorsFor(2));
        $this->assertSame([], $report->errorsFor(3));
    }

    public function test_ten_dang_nhap_hs_va_ph_da_ton_tai_thi_bao_loi(): void
    {
        User::factory()->create(['school_id' => $this->school->id, 'username' => 'HS005']);
        User::factory()->create(['school_id' => $this->school->id, 'username' => 'PH006']);

        $report = $this->validator->validate($this->school->id, [
            $this->row(2, '005'),
            $this->row(3, '006'),
            $this->row(4, '007'),
        ]);

        $this->assertSame(['Tên đăng nhập HS005 đã tồn tại.'], $report->errorsFor(2));
        $this->assertSame(['Tên đăng nhập PH006 đã tồn tại.'], $report->errorsFor(3));
        $this->assertSame([], $report->errorsFor(4));
    }

    public function test_lop_khong_co_trong_nam_hoc_hien_tai_thi_bao_loi(): void
    {
        $oldYear = $this->yearOf($this->school, '2025-2026', false);
        $this->classOf($this->school, $oldYear, '11A1');

        $other = School::factory()->create();
        $this->classOf($other, $this->yearOf($other, '2026-2027', true), '12A9');

        $report = $this->validator->validate($this->school->id, [
            $this->row(2, '001', '11A1'),
            $this->row(3, '002', '12A9'),
            $this->row(4, '003', '99Z'),
        ]);

        foreach ([2 => '11A1', 3 => '12A9', 4 => '99Z'] as $line => $name) {
            $this->assertSame(["Lớp {$name} không có trong năm học hiện tại (2026-2027)."], $report->errorsFor($line));
            $this->assertNull($report->classIdFor($line));
        }

        $this->assertFalse($report->isValid());
    }

    public function test_giu_nguyen_loi_dinh_dang_cua_dong_va_gop_them_loi_csdl(): void
    {
        $report = $this->validator->validate($this->school->id, [
            $this->row(2, '001', '12A1', ['Thiếu họ tên.']),
            $this->row(3, '002', '99Z', ['Thiếu họ tên.']),
        ]);

        $this->assertSame(['Thiếu họ tên.'], $report->errorsFor(2));
        $this->assertSame(
            ['Thiếu họ tên.', 'Lớp 99Z không có trong năm học hiện tại (2026-2027).'],
            $report->errorsFor(3),
        );
    }

    public function test_tep_khong_co_dong_du_lieu_thi_khong_hop_le(): void
    {
        $report = $this->validator->validate($this->school->id, []);

        $this->assertSame(0, $report->total());
        $this->assertFalse($report->isValid());
    }

    public function test_truong_chua_co_nam_hoc_hien_tai_thi_bao_loi_ca_tep(): void
    {
        $empty = School::factory()->create();

        try {
            $this->validator->validate($empty->id, [$this->row(2)]);
        } catch (Throwable $e) {
            $this->assertInstanceOf(ValidationException::class, $e);
            $this->assertArrayHasKey('file', $e->errors());

            return;
        }

        $this->fail('Truong chua co nam hoc hien tai phai bao loi ca tep');
    }
}