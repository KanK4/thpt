<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\Setting;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
- Trang Phân tích của học sinh qua HTTP thật: quyền, nội dung cảnh báo, chọn kỳ, mục menu.
 */
class StudentAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
        $this->semester = $this->semesterNumber(1);

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => '12A2',
            'grade_level' => 12,
        ]);
        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
        ]);

        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);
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

    /** Toán đủ cột, mọi điểm cùng giá trị $flat (ĐTB môn cũng bằng $flat), đã công bố hoặc nháp. */
    private function fillMath(Semester $semester, string $flat, ScoreStatus $status = ScoreStatus::Published): void
    {
        $cells = [
            [ScoreType::Regular, 1],
            [ScoreType::Regular, 2],
            [ScoreType::Regular, 3],
            [ScoreType::Midterm, 1],
            [ScoreType::Final, 1],
        ];

        foreach ($cells as [$type, $seq]) {
            Score::create([
                'school_id' => $this->school->id,
                'student_id' => $this->student->id,
                'subject_id' => $this->math->id,
                'semester_id' => $semester->id,
                'type' => $type,
                'seq' => $seq,
                'value' => $flat,
                'score_date' => '2026-10-01',
                'status' => $status,
                'published_at' => $status === ScoreStatus::Published ? now() : null,
            ]);
        }
    }

    private function url(array $query = []): string
    {
        return route('student.analysis', ['student' => $this->student] + $query);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_trang_phan_tich(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $otherUser->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->actingAs($otherUser)->get($this->url())->assertForbidden();
    }

    public function test_hoc_sinh_thay_canh_bao_mon_duoi_muc_dat(): void
    {
        $this->fillMath($this->semester, '4');

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertViewIs('student.analysis')
            ->assertSee('Có 1 môn cần quan tâm.')
            ->assertSee('1 môn · dưới mức đạt')
            ->assertSee('Mon TOAN: điểm trung bình 4,0 đang dưới mức đạt');
        $this->assertCount(1, $response->viewData('d')['alerts']);
    }

    public function test_phu_huynh_thay_cung_canh_bao_cua_con(): void
    {
        $this->fillMath($this->semester, '4');

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Mon TOAN: điểm trung bình 4,0 đang dưới mức đạt');
    }

    public function test_chua_co_diem_cong_bo_thi_hien_chua_co_du_lieu(): void
    {
        $this->fillMath($this->semester, '4', ScoreStatus::Draft);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có dữ liệu')
            ->assertDontSee('Dưới mức đạt');
    }

    public function test_diem_tot_thi_bao_chua_co_mon_nao_can_quan_tam(): void
    {
        $this->fillMath($this->semester, '8');

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có môn nào cần quan tâm.');
    }

    public function test_chon_ky_bang_tham_so_semester(): void
    {
        $this->travelTo('2027-02-01'); // đang trong học kỳ 2
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester, '4'); // kỳ 1: dưới mức đạt
        $this->fillMath($second, '8');         // kỳ 2: tốt, là kỳ mặc định

        $default = $this->actingAs($this->studentUser)->get($this->url());
        $chosen = $this->actingAs($this->studentUser)->get($this->url(['semester' => $this->semester->id]));

        $this->assertSame($second->id, $default->viewData('d')['semester']['id']);
        $this->assertSame([], $default->viewData('d')['alerts']);
        $this->assertSame($this->semester->id, $chosen->viewData('d')['semester']['id']);
        $this->assertCount(1, $chosen->viewData('d')['alerts']);
    }

    public function test_bo_loc_ky_tro_ve_trang_phan_tich(): void
    {
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester, '8');
        $this->fillMath($second, '8');

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee($this->url(['semester' => $this->semester->id]), false)
            ->assertSee($this->url(['semester' => $second->id]), false);
    }

    public function test_hai_nut_loc_va_nut_xem_bang_diem_dung_hoc_ky(): void
    {
        $this->travelTo('2027-02-01'); // đang trong học kỳ 2
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester, '4');
        $this->fillMath($second, '4');

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'class="fdd-btn"'));
        $this->assertStringContainsString('Xem bảng điểm', $content);
        $this->assertStringContainsString(route('student.scores', ['student' => $this->student, 'semester' => $second->id]).'#mon-'.$this->math->id, $content);
    }

    public function test_menu_phan_tich_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    public function test_bieu_do_so_sanh_va_xu_huong_tung_mon(): void
    {
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester, '6');
        $this->fillMath($second, '8');

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('So sánh các môn')
            ->assertSee('Xu hướng từng môn')
            ->assertSee('Tăng 2,0')
            ->assertDontSee('Cần cải thiện'); // chỉ có một môn thì không xếp mạnh, yếu
    }

    private function enableAi(): FakeAiClient
    {
        $fake = new FakeAiClient('Ke hoach tu AI');
        $this->app->instance(AiClient::class, $fake);
        Setting::create(['school_id' => $this->school->id, 'setting_key' => config('ai.enabled_key'), 'setting_value' => '1']);

        return $fake;
    }

    public function test_ai_goi_y_khac_nhau_cho_hoc_sinh_va_phu_huynh_va_khong_gui_ten(): void
    {
        $this->fillMath($this->semester, '6');
        $fake = $this->enableAi();

        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->actingAs($user)->followingRedirects()
                ->post(route('student.analysis.plan', $this->student), ['semester' => $this->semester->id])
                ->assertOk()
                ->assertSee('Ke hoach tu AI');
        }

        $this->assertStringContainsString('cố vấn học tập', $fake->calls[0]['system']);
        $this->assertStringContainsString('cho phụ huynh', $fake->calls[1]['system']);
        $sent = $fake->calls[0]['messages'][0]->content;
        $this->assertStringContainsString('Mon TOAN', $sent);
        foreach (['Hoc sinh HS001', 'HS001', '12A2'] as $secret) {
            $this->assertStringNotContainsString($secret, $sent);
        }
    }

    public function test_ai_gioi_han_so_lan_moi_ngay(): void
    {
        $this->fillMath($this->semester, '6');
        $fake = $this->enableAi();
        config(['ai.limits.daily_plans' => 1]);
        $url = route('student.analysis.plan', $this->student);

        $this->actingAs($this->studentUser)->post($url)->assertSessionHas('ai_summary');
        $this->actingAs($this->studentUser)->post($url)->assertSessionHasErrors('ai');
        $this->assertCount(1, $fake->calls);
    }

    public function test_ai_tat_thi_khong_goi_va_nguoi_khac_khong_dung_duoc(): void
    {
        $this->fillMath($this->semester, '6');
        $url = route('student.analysis.plan', $this->student);

        $this->actingAs($this->studentUser)->get($this->url())->assertSee('Trợ lý AI đang tắt');
        $this->actingAs($this->studentUser)->post($url)->assertSessionHasErrors('ai');

        $other = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->actingAs($other)->post($url)->assertForbidden();
    }
}
