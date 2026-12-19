<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang "Tra cứu lớp" của GVCN (nhóm G2b): quyền, bộ lọc, AI dịch câu hỏi thành bộ lọc. Không gọi mạng. */
class HomeroomLookupPageTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private User $teacherUser;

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

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $user->id,
            'teacher_code' => $code, 'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function student(string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        return $student;
    }

    private function url(array $extra = []): string
    {
        return route('teacher.homeroom.lookup', ['schoolClass' => $this->class, 'semester' => $this->semester->id] + $extra);
    }

    private function enableAi(string $reply): FakeAiClient
    {
        Setting::forceCreate([
            'school_id' => $this->school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => '1',
        ]);

        $fake = new FakeAiClient($reply);
        $this->app->instance(AiClient::class, $fake);

        return $fake;
    }

    public function test_gvcn_mo_trang_tra_cuu(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Tra cứu học sinh lớp 12A1')
            ->assertSee('Bộ lọc')
            ->assertSee('Trợ lý AI đang tắt')
            ->assertDontSee('Hỏi AI')
            ->assertDontSee('Điều kiện đang lọc');
    }

    public function test_bo_loc_hop_le_hien_dieu_kien_dang_loc(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->url(['rating' => 'kha', 'conduct' => 'none', 'below_any' => 1]))
            ->assertOk()
            ->assertSee('Điều kiện đang lọc')
            ->assertSee('Kết quả học tập: Khá')
            ->assertSee('Rèn luyện: chưa đánh giá')
            ->assertSee('Có ít nhất một môn dưới mức đạt');
    }

    public function test_bo_loc_la_bi_bo_qua_khong_loi(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get($this->url(['subject' => 999, 'op' => 'DROP TABLE', 'value' => 'abc', 'rating' => 'gioi', 'conduct' => ['x']]))
            ->assertOk()
            ->assertDontSee('Điều kiện đang lọc');
    }

    public function test_trang_co_o_hoi_ai_khi_ai_bat(): void
    {
        $this->student('HS001');
        $this->enableAi('{"rating": "kha"}');

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Hỏi AI')
            ->assertDontSee('Trợ lý AI đang tắt');
    }

    public function test_giao_vien_khac_vai_tro_khac_va_khach_bi_chan(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($other)->post(route('teacher.homeroom.lookup.ask', $this->class), ['semester' => $this->semester->id, 'question' => 'x'])->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->url())->assertForbidden();
        }

        auth()->guard()->logout();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoi_ai_chuyen_ve_trang_kem_bo_loc(): void
    {
        $this->student('HS001');
        $fake = $this->enableAi('{"rating": "kha", "conduct": "tot"}');

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.lookup.ask', $this->class), [
                'semester' => $this->semester->id,
                'question' => 'Em nào xếp loại Khá mà rèn luyện Tốt?',
            ])
            ->assertRedirect($this->url(['rating' => 'kha', 'conduct' => 'tot']))
            ->assertSessionHas('status');

        $this->assertCount(1, $fake->calls);
        $this->assertStringNotContainsString('Hoc sinh HS001', $fake->calls[0]['messages'][0]->content);
        $this->assertStringNotContainsString('HS001', $fake->calls[0]['messages'][0]->content);
    }

    public function test_hoi_ai_khi_ai_tat_bi_chan(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post(route('teacher.homeroom.lookup.ask', $this->class), [
                'semester' => $this->semester->id,
                'question' => 'Em nào xếp loại Khá?',
            ])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('lookup');
    }

    public function test_ai_tra_loi_khong_hieu_thi_bao_loi(): void
    {
        $this->student('HS001');
        $this->enableAi('khong phai json');

        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post(route('teacher.homeroom.lookup.ask', $this->class), [
                'semester' => $this->semester->id,
                'question' => 'Em nào xếp loại Khá?',
            ])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('lookup');
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_thi_404(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $old = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $otherYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);
        $this->enableAi('{"rating": "kha"}');

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.lookup.ask', $this->class), ['semester' => $old->id, 'question' => 'Em nào Khá?'])
            ->assertNotFound();
    }
}
