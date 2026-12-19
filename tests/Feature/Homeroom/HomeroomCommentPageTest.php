<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\HomeroomComment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use App\Services\Homeroom\CommentSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang "Nhận xét học bạ" của GVCN (nhóm G1b): quyền, lưu, gợi ý AI không tự lưu. Không gọi mạng. */
class HomeroomCommentPageTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private Semester $semester2;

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
        $this->semester2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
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

    private function student(string $code, bool $inClass = true): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);

        if ($inClass) {
            ClassStudent::create([
                'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
            ]);
        }

        return $student;
    }

    private function url(array $extra = []): string
    {
        return route('teacher.homeroom.comments', ['schoolClass' => $this->class, 'semester' => $this->semester->id] + $extra);
    }

    private function enableAi(): FakeAiClient
    {
        Setting::forceCreate([
            'school_id' => $this->school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => '1',
        ]);

        $fake = new FakeAiClient('{"1": "Không được gọi."}');
        $this->app->instance(AiClient::class, $fake);

        return $fake;
    }

    public function test_gvcn_mo_trang_va_thay_danh_sach_lop(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Nhận xét học bạ lớp 12A1')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Trợ lý AI đang tắt')
            ->assertDontSee('Gợi ý cho');
    }

    public function test_trang_co_nut_goi_y_khi_ai_bat(): void
    {
        $this->student('HS001');
        $this->enableAi();

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Gợi ý cho '.CommentSuggestionService::MAX_PER_CALL.' em còn trống')
            ->assertSee('Chưa có điểm đã công bố, chưa gợi ý được');
    }

    public function test_giao_vien_khac_vai_tro_khac_va_khach_bi_chan(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($other)->post(route('teacher.homeroom.comments.store', $this->class), ['semester' => $this->semester->id])->assertForbidden();
        $this->actingAs($other)->post(route('teacher.homeroom.comments.suggest', $this->class), ['semester' => $this->semester->id])->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->url())->assertForbidden();
        }

        auth()->guard()->logout();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_luu_nhan_xet_roi_hien_lai_trong_o(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.comments.store', $this->class), [
                'semester' => $this->semester->id,
                'items' => [$a->id => 'Em chăm chỉ, cần giữ vững.'],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHas('status');

        $this->assertSame('Em chăm chỉ, cần giữ vững.', HomeroomComment::where('student_id', $a->id)->value('content'));

        $this->actingAs($this->teacherUser)->get($this->url())->assertOk()->assertSee('Em chăm chỉ, cần giữ vững.');
    }

    public function test_nhan_xet_qua_dai_bi_tu_choi_va_khong_luu(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post(route('teacher.homeroom.comments.store', $this->class), [
                'semester' => $this->semester->id,
                'items' => [$a->id => str_repeat('a', 1001)],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('comment');

        $this->assertSame(0, HomeroomComment::count());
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

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.comments.store', $this->class), ['semester' => $old->id, 'items' => []])
            ->assertNotFound();
    }

    public function test_hoc_ky_khoa_diem_chi_xem_khong_co_o_nhap(): void
    {
        $a = $this->student('HS001');
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Học kỳ đã khóa điểm')
            ->assertDontSee('name="items['.$a->id.']"', false);
    }

    public function test_goi_y_khi_ai_tat_bi_chan(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post(route('teacher.homeroom.comments.suggest', $this->class), [
                'semester' => $this->semester->id,
                'only' => $a->id,
            ])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('comment');
    }

    public function test_goi_y_em_chua_co_diem_thi_khong_goi_ai_va_giu_noi_dung_dang_nhap(): void
    {
        $a = $this->student('HS001');
        $fake = $this->enableAi();

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.comments.suggest', $this->class), [
                'semester' => $this->semester->id,
                'only' => $a->id,
                'items' => [$a->id => 'Đang gõ dở'],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHas('status')
            ->assertSessionHasInput('items', [$a->id => 'Đang gõ dở']);

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, HomeroomComment::count());
    }

    public function test_goi_y_cho_em_con_trong_ma_chua_ai_co_diem_bao_het_viec(): void
    {
        $this->student('HS001');
        $fake = $this->enableAi();

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.comments.suggest', $this->class), [
                'semester' => $this->semester->id,
                'mode' => 'empty',
            ])
            ->assertRedirect($this->url())
            ->assertSessionHas('status');

        $this->assertSame([], $fake->calls);
    }
}
