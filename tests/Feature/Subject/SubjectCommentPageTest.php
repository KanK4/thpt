<?php

namespace Tests\Feature\Subject;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use App\Services\Subject\SubjectCommentSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang "Nhận xét môn" của giáo viên bộ môn (nhóm H4b): quyền, lưu, gợi ý AI không tự lưu. Không gọi mạng. */
class SubjectCommentPageTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private SchoolClass $class;

    private User $teacherUser;

    private Teacher $teacher;

    private Subject $math;

    private TeachingAssignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->hk1 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => null,
        ]);

        $this->math = Subject::create([
            'school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Mon Toan Thu',
            'type' => SubjectType::Scored, 'is_elective' => false,
        ]);
        SubjectLevel::forceCreate(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 35]);

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id, 'subject_id' => $this->math->id,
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

    /** Đủ 2 TX, GK, CK đã công bố cùng một giá trị. */
    private function give(Student $student, string $value): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            Score::create([
                'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $this->math->id,
                'semester_id' => $this->hk1->id, 'type' => $type, 'seq' => $seq, 'value' => $value,
                'score_date' => '2026-10-01', 'status' => ScoreStatus::Published, 'published_at' => now(),
            ]);
        }
    }

    private function url(array $extra = []): string
    {
        return route('teacher.subject.comments', ['assignment' => $this->assignment->id, 'semester' => $this->hk1->id] + $extra);
    }

    private function storeUrl(): string
    {
        return route('teacher.subject.comments.store', $this->assignment->id);
    }

    private function suggestUrl(): string
    {
        return route('teacher.subject.comments.suggest', $this->assignment->id);
    }

    private function enableAi(string $reply = '{"1": "Không được gọi."}'): FakeAiClient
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

    public function test_giao_vien_mo_trang_va_thay_danh_sach_lop(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertViewIs('teacher.subject.comments')
            ->assertSee('Nhận xét môn Mon Toan Thu')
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
            ->assertSee('Gợi ý cho '.SubjectCommentSuggestionService::MAX_PER_CALL.' em còn trống')
            ->assertSee('Chưa có kết quả đã công bố, chưa gợi ý được');
    }

    public function test_trang_nhap_diem_co_nut_nhan_xet_mon(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.subject.comments', $this->assignment->id), false)
            ->assertSee('Nhận xét môn');
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($other)->post($this->storeUrl(), ['semester' => $this->hk1->id])->assertForbidden();
        $this->actingAs($other)->post($this->suggestUrl(), ['semester' => $this->hk1->id])->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->url())->assertForbidden();
            $this->actingAs($user)->post($this->storeUrl(), ['semester' => $this->hk1->id])->assertForbidden();
        }

        $this->assertSame(0, SubjectComment::count());

        $this->app['auth']->forgetGuards();
        $this->get($this->url())->assertRedirect(route('login'));
        $this->post($this->storeUrl(), [])->assertRedirect(route('login'));
    }

    public function test_luu_nhan_xet_roi_hien_lai_trong_o(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), [
                'semester' => $this->hk1->id,
                'items' => [$a->id => 'Em học đều, cần luyện thêm bài khó.'],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHas('status');

        $saved = SubjectComment::query()->where('student_id', $a->id)->sole();
        $this->assertSame('Em học đều, cần luyện thêm bài khó.', $saved->content);
        $this->assertSame($this->math->id, $saved->subject_id);

        $this->actingAs($this->teacherUser)->get($this->url())->assertOk()->assertSee('Em học đều, cần luyện thêm bài khó.');
    }

    public function test_nhan_xet_qua_dai_bi_tu_choi_va_khong_luu(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post($this->storeUrl(), [
                'semester' => $this->hk1->id,
                'items' => [$a->id => str_repeat('a', 1001)],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('comment');

        $this->assertSame(0, SubjectComment::count());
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
            ->post($this->storeUrl(), ['semester' => $old->id, 'items' => []])
            ->assertNotFound();
    }

    public function test_hoc_ky_khoa_diem_chi_xem_khong_co_o_nhap(): void
    {
        $a = $this->student('HS001');
        $this->hk1->forceFill(['grades_locked_at' => now()])->save();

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
            ->post($this->suggestUrl(), ['semester' => $this->hk1->id, 'only' => $a->id])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors('comment');
    }

    public function test_goi_y_em_chua_co_diem_thi_khong_goi_ai_va_giu_noi_dung_dang_nhap(): void
    {
        $a = $this->student('HS001');
        $fake = $this->enableAi();

        $this->actingAs($this->teacherUser)
            ->post($this->suggestUrl(), [
                'semester' => $this->hk1->id,
                'only' => $a->id,
                'items' => [$a->id => 'Đang gõ dở'],
            ])
            ->assertRedirect($this->url())
            ->assertSessionHas('status')
            ->assertSessionHasInput('items', [$a->id => 'Đang gõ dở']);

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, SubjectComment::count());
    }

    public function test_goi_y_cho_em_con_trong_ma_chua_ai_co_diem_bao_het_viec(): void
    {
        $this->student('HS001');
        $fake = $this->enableAi();

        $this->actingAs($this->teacherUser)
            ->post($this->suggestUrl(), ['semester' => $this->hk1->id, 'mode' => 'empty'])
            ->assertRedirect($this->url())
            ->assertSessionHas('status');

        $this->assertSame([], $fake->calls);
    }

    public function test_goi_y_em_co_diem_dien_vao_o_an_danh_va_khong_tu_luu(): void
    {
        $a = $this->student('HS-SECRET-7');
        $this->give($a, '8.00');
        $fake = $this->enableAi('{"1": "Em học tốt môn Toán, hãy giữ vững nhé."}');

        $this->actingAs($this->teacherUser)
            ->post($this->suggestUrl(), ['semester' => $this->hk1->id, 'mode' => 'empty'])
            ->assertRedirect($this->url())
            ->assertSessionHas('suggested', [$a->id])
            ->assertSessionHasInput('items', [$a->id => 'Em học tốt môn Toán, hãy giữ vững nhé.']);

        $this->assertCount(1, $fake->calls);
        $prompt = $fake->calls[0]['messages'][0]->content;
        $this->assertStringContainsString('HS1:', $prompt);
        $this->assertStringContainsString('8,0', $prompt);
        $this->assertStringNotContainsString('HS-SECRET-7', $prompt);
        $this->assertStringNotContainsString('Hoc sinh', $prompt);

        $this->assertSame(0, SubjectComment::count());
    }
}
