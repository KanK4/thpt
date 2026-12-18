<?php

namespace Tests\Feature\Homeroom;

use App\Enums\ConductLevel;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ConductRating;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\Homeroom\StudentConductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Học sinh và phụ huynh chỉ thấy kết quả rèn luyện khi GVCN đã chốt (nhóm E3). */
class StudentConductViewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private Semester $semester2;

    private User $studentUser;

    private User $guardianUser;

    private User $raterUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->semester2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        $this->studentUser = User::factory()->passwordChanged()->create(['school_id' => $this->school->id, 'role' => Role::Student]);
        $this->guardianUser = User::factory()->passwordChanged()->create(['school_id' => $this->school->id, 'role' => Role::Guardian]);
        $this->raterUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->student = Student::forceCreate([
            'school_id' => $this->school->id, 'student_code' => 'HS001', 'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01', 'user_id' => $this->studentUser->id, 'parent_user_id' => $this->guardianUser->id,
        ]);
    }

    private function rate(Semester $semester, ConductLevel $level, ?string $note, bool $published): void
    {
        ConductRating::create([
            'school_id' => $this->school->id, 'student_id' => $this->student->id, 'semester_id' => $semester->id,
            'level' => $level, 'note' => $note, 'rated_by' => $this->raterUser->id,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function page(User $user)
    {
        return $this->actingAs($user)->get(route('student.dashboard', ['student' => $this->student]));
    }

    public function test_chua_chot_thi_hoc_sinh_khong_thay_muc_va_ghi_chu(): void
    {
        $this->rate($this->semester, ConductLevel::Tot, 'Ghi chu bi mat 111', false);

        $response = $this->page($this->studentUser);

        $response->assertOk()
            ->assertSee('Kết quả rèn luyện')
            ->assertSee('chưa công bố')
            ->assertDontSee('Ghi chu bi mat 111');
    }

    public function test_da_chot_thi_hoc_sinh_va_phu_huynh_deu_thay_muc_va_ghi_chu(): void
    {
        $this->rate($this->semester, ConductLevel::Tot, 'Co gang rat tot 222', true);

        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->page($user)->assertOk()
                ->assertSee('Học kỳ 1 · 2026-2027')
                ->assertSee('Tốt')
                ->assertSee('Co gang rat tot 222')
                ->assertDontSee('Cả năm 2026-2027');
        }
    }

    public function test_ca_nam_chi_hien_khi_ca_hai_hoc_ky_da_chot(): void
    {
        $this->rate($this->semester, ConductLevel::Tot, null, true);
        $this->rate($this->semester2, ConductLevel::Kha, null, false);

        $this->page($this->studentUser)->assertOk()->assertDontSee('Cả năm 2026-2027');

        ConductRating::query()->where('semester_id', $this->semester2->id)->update(['published_at' => now()]);

        // HK1 Tốt, HK2 Khá -> cả năm Khá (học kỳ II quyết định).
        $this->page($this->studentUser)->assertOk()
            ->assertSee('Cả năm 2026-2027')
            ->assertSeeInOrder(['Cả năm 2026-2027', 'Khá']);
    }

    public function test_service_chon_dung_ky_va_bo_qua_ky_chua_chot(): void
    {
        $this->rate($this->semester, ConductLevel::Dat, 'Ky mot', true);
        $this->rate($this->semester2, ConductLevel::Kha, 'Ky hai', false);

        $service = new StudentConductService();

        // Không chỉ định kỳ: lấy kỳ mới nhất CÓ đánh giá đã chốt (HK1, vì HK2 chưa chốt).
        $auto = $service->forStudent($this->student);
        $this->assertSame('dat', $auto['rating']['level']);
        $this->assertNull($auto['year']);

        // Chỉ định HK2 chưa chốt: có nhãn kỳ nhưng không có đánh giá.
        $second = $service->forStudent($this->student, $this->semester2->id);
        $this->assertSame('Học kỳ 2 · 2026-2027', $second['semester_label']);
        $this->assertNull($second['rating']);
    }

    public function test_hoc_sinh_chua_co_danh_gia_nao_thi_trang_van_mo_duoc(): void
    {
        $result = (new StudentConductService())->forStudent($this->student);

        $this->assertSame(['semester_label' => null, 'rating' => null, 'year' => null], $result);
        $this->page($this->studentUser)->assertOk()->assertSee('chưa công bố');
    }
}
