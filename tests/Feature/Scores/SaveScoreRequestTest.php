<?php

namespace Tests\Feature\Scores;

use App\Http\Requests\Scores\SaveScoreRequest;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveScoreRequestTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> */
    private array $valid;

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $semester = Semester::forceCreate([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $student = Student::create([
            'school_id' => $school->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $subject = Subject::forceCreate([
            'school_id' => $school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
        ]);

        $this->valid = [
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => 'TX',
            'seq' => 1,
            'value' => '8,5',
        ];
    }

    /** @return array<string, mixed> dữ liệu đã kiểm; ném ValidationException nếu sai */
    private function validate(array $overrides = []): array
    {
        $request = SaveScoreRequest::create('/', 'POST', array_merge($this->valid, $overrides));
        $request->setContainer(app())->setRedirector(app(Redirector::class));
        $request->validateResolved();

        return $request->validated();
    }

    /** @return array<string, list<string>> */
    private function errors(array $overrides): array
    {
        try {
            $this->validate($overrides);
        } catch (ValidationException $e) {
            return $e->errors();
        }

        return [];
    }

    public function test_du_lieu_hop_le_qua_va_dau_phay_duoc_doi_thanh_dau_cham(): void
    {
        $data = $this->validate();

        $this->assertSame('8.5', $data['value']);
        $this->assertSame('TX', $data['type']);
    }

    public function test_hai_dau_mut_0_va_10_hop_le(): void
    {
        $this->assertSame('0', $this->validate(['value' => '0'])['value']);
        $this->assertSame('10', $this->validate(['value' => '10'])['value']);
    }

    public function test_diem_ngoai_thang_diem_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('value', $this->errors(['value' => '10,5']));
        $this->assertArrayHasKey('value', $this->errors(['value' => '-1']));
    }

    public function test_diem_co_hon_mot_chu_so_thap_phan_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('value', $this->errors(['value' => '7,25']));
        $this->assertArrayHasKey('value', $this->errors(['value' => '7,555']));
    }

    public function test_diem_khong_phai_so_hoac_de_trong_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('value', $this->errors(['value' => 'abc']));
        $this->assertArrayHasKey('value', $this->errors(['value' => '']));
    }

    public function test_loai_diem_khong_hop_le_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('type', $this->errors(['type' => 'XX']));
    }

    public function test_cot_diem_khong_hop_le_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('seq', $this->errors(['seq' => 0]));
        $this->assertArrayHasKey('seq', $this->errors(['seq' => 'a']));
    }

    public function test_hoc_sinh_khong_ton_tai_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('student_id', $this->errors(['student_id' => 999999]));
    }

    public function test_thieu_truong_bat_buoc_bi_tu_choi(): void
    {
        $this->assertArrayHasKey('semester_id', $this->errors(['semester_id' => null]));
    }
}