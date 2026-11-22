<?php

namespace Tests\Feature\Goals;

use App\Enums\ScoreSource;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Combination;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;
use App\Services\Goals\CombinationScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Điểm tổ hợp tham khảo: nguồn điểm, tổng, môn thiếu, tạm tính.
 * Tổ hợp A01 gồm Mon ANH, Mon LY, Mon TOAN (xếp theo tên). ĐTB dựng tay trong SemesterReport.
 * Cả năm: Toán (7,0 và 8,0) = (7 + 16) / 3 = 7,7.
 */
class CombinationScoreServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $first;

    private Semester $second;

    private Student $student;

    private Subject $math;

    private Subject $physics;

    private Subject $english;

    private Combination $combination;

    private CombinationScoreService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CombinationScoreService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->first = $this->semesterNumber(1);
        $this->second = $this->semesterNumber(2);
        $this->student = $this->newStudent('HS001');

        $this->math = $this->subject('TOAN');
        $this->physics = $this->subject('LY');
        $this->english = $this->subject('ANH');

        $this->combination = Combination::create(['code' => 'A01', 'name' => 'Toan, Ly, Anh']);
        $this->combination->subjects()->attach([$this->math->id, $this->physics->id, $this->english->id]);
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function semesterNumber(int $number): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => $number,
            'start_date' => $number === 1 ? '2026-09-05' : '2027-01-25',
            'end_date' => $number === 1 ? '2027-01-15' : '2027-05-31',
        ]);
    }

    private function newStudent(string $code): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function subject(string $code): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);
    }

    private function choose(ScoreSource $source, ?Student $student = null, ?int $yearId = null): void
    {
        StudentCombination::create([
            'student_id' => ($student ?? $this->student)->id,
            'combination_id' => $this->combination->id,
            'score_source' => $source,
            'academic_year_id' => $yearId,
        ]);
    }

    /** @param array<int, array{0: string, 1?: bool}> $averages môn => [ĐTB, tạm tính] */
    private function report(Semester $semester, array $averages): SemesterReport
    {
        $subjects = [];
        foreach ($averages as $subjectId => $row) {
            $subjects[] = new SubjectAverage($subjectId, "Mon {$subjectId}", $row[0], $row[1] ?? false);
        }

        return new SemesterReport($semester, 12, $subjects, null, false);
    }

    /** @return list<SemesterReport> học kỳ 1 và 2 đủ ba môn */
    private function fullReports(): array
    {
        return [
            $this->report($this->first, [
                $this->math->id => ['7.0'],
                $this->physics->id => ['6.0'],
                $this->english->id => ['9.0'],
            ]),
            $this->report($this->second, [
                $this->math->id => ['8.0'],
                $this->physics->id => ['6.0'],
                $this->english->id => ['9.0'],
            ]),
        ];
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_chua_chon_to_hop_thi_danh_sach_rong(): void
    {
        $this->assertSame([], $this->service->forStudent($this->student, $this->fullReports()));
    }

    public function test_nguon_hoc_ky_1_cong_diem_ba_mon(): void
    {
        $this->choose(ScoreSource::Semester1);

        $result = $this->service->forStudent($this->student, $this->fullReports())[0];

        $this->assertSame('A01', $result->code);
        $this->assertSame('22.0', $result->total);
        $this->assertTrue($result->complete());
        $this->assertSame([], $result->missing);
        $this->assertFalse($result->provisional);
        $this->assertSame(
            ['Mon ANH', 'Mon LY', 'Mon TOAN'],
            array_column($result->parts, 'name'),
        );
        $this->assertSame($this->year->id, $result->academicYearId);
    }

    public function test_nguon_hoc_ky_2(): void
    {
        $this->choose(ScoreSource::Semester2);

        $this->assertSame('23.0', $this->service->forStudent($this->student, $this->fullReports())[0]->total);
    }

    public function test_nguon_ca_nam_dung_cong_thuc_hk1_cong_2_hk2_chia_3(): void
    {
        $this->choose(ScoreSource::Year);

        $result = $this->service->forStudent($this->student, $this->fullReports())[0];

        $this->assertSame(['9.0', '6.0', '7.7'], array_column($result->parts, 'average'));
        $this->assertSame('22.7', $result->total);
    }

    public function test_thieu_mon_thi_khong_co_tong_va_bao_ten_mon_thieu(): void
    {
        $this->choose(ScoreSource::Semester1);
        $reports = [$this->report($this->first, [
            $this->math->id => ['7.0'],
            $this->physics->id => ['6.0'],
        ])];

        $result = $this->service->forStudent($this->student, $reports)[0];

        $this->assertNull($result->total);
        $this->assertFalse($result->complete());
        $this->assertSame(['Mon ANH'], $result->missing);
        $this->assertCount(2, $result->parts);
    }

    public function test_nguon_ca_nam_thieu_hoc_ky_2_thi_khong_co_tong(): void
    {
        $this->choose(ScoreSource::Year);

        $result = $this->service->forStudent($this->student, [$this->fullReports()[0]])[0];

        $this->assertNull($result->total);
        $this->assertSame(['Mon ANH', 'Mon LY', 'Mon TOAN'], $result->missing);
        $this->assertSame([], $result->parts);
    }

    public function test_khong_co_bao_cao_nao_thi_khong_co_tong(): void
    {
        $this->choose(ScoreSource::Semester1);

        $result = $this->service->forStudent($this->student, [])[0];

        $this->assertNull($result->total);
        $this->assertNull($result->academicYearId);
        $this->assertCount(3, $result->missing);
    }

    public function test_nam_hoc_khac_chua_co_diem_thi_khong_co_tong(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-05',
            'end_date' => '2026-05-31',
            'is_current' => false,
        ]);
        $this->choose(ScoreSource::Semester1, null, $otherYear->id);

        $result = $this->service->forStudent($this->student, $this->fullReports())[0];

        $this->assertNull($result->total);
        $this->assertSame($otherYear->id, $result->academicYearId);
    }

    public function test_co_mon_tam_tinh_thi_ghi_co(): void
    {
        $this->choose(ScoreSource::Semester1);
        $reports = [$this->report($this->first, [
            $this->math->id => ['7.0', true],
            $this->physics->id => ['6.0'],
            $this->english->id => ['9.0'],
        ])];

        $result = $this->service->forStudent($this->student, $reports)[0];

        $this->assertSame('22.0', $result->total);
        $this->assertTrue($result->provisional);
    }

    public function test_bo_qua_lua_chon_cua_hoc_sinh_khac(): void
    {
        $this->choose(ScoreSource::Semester1, $this->newStudent('HS002'));

        $this->assertSame([], $this->service->forStudent($this->student, $this->fullReports()));
    }
}