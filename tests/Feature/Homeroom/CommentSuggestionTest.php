<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AcademicRating;
use App\Enums\ConductLevel;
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
use App\Services\Ai\AiException;
use App\Services\Ai\FakeAiClient;
use App\Services\Homeroom\CommentFacts;
use App\Services\Homeroom\CommentSuggestionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** AI gợi ý nhận xét học bạ (nhóm G1): ẩn danh, chỉ gợi ý, lỗi và giới hạn. Không gọi mạng (FakeAiClient). */
class CommentSuggestionTest extends TestCase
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

    private function enableAi(): void
    {
        Setting::forceCreate([
            'school_id' => $this->school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => '1',
        ]);
    }

    private function service(FakeAiClient $fake): CommentSuggestionService
    {
        $this->app->instance(AiClient::class, $fake);

        return $this->app->make(CommentSuggestionService::class);
    }

    private function failsWithComment(callable $call): void
    {
        try {
            $call();
            $this->fail('Phải ném ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('comment', $e->errors());
        }
    }

    /** @return array<string, mixed> */
    private function row(): array
    {
        return [
            'student' => new Student(['full_name' => 'Nguyen Van Bi Mat', 'student_code' => 'HS-SECRET-77']),
            'cells' => [
                1 => ['average' => '8.6', 'provisional' => false, 'below' => false],
                2 => ['average' => '8.2', 'provisional' => false, 'below' => false],
                3 => ['average' => '9.0', 'provisional' => false, 'below' => false],
                4 => ['average' => '4.5', 'provisional' => true, 'below' => true],
                5 => ['average' => '6.0', 'provisional' => false, 'below' => false],
            ],
            'comments' => [10 => true, 11 => false],
            'overall' => '7.2',
            'provisional' => true,
            'rating' => AcademicRating::Kha,
        ];
    }

    private function names(): array
    {
        return [1 => 'Toán', 2 => 'Vật lí', 3 => 'Ngữ văn', 4 => 'Hóa học', 5 => 'Lịch sử'];
    }

    public function test_facts_an_danh_va_du_so_lieu(): void
    {
        $text = CommentFacts::describe($this->row(), $this->names(), [10 => 'Âm nhạc', 11 => 'Thể dục'], 2, ConductLevel::Tot);

        $this->assertStringContainsString('ĐTB chung 7,2 (có môn tạm tính)', $text);
        $this->assertStringContainsString('kết quả học tập: Khá', $text);
        $this->assertStringContainsString('môn nổi bật: Ngữ văn 9,0, Toán 8,6', $text);
        $this->assertStringNotContainsString('Vật lí 8,2', $text);
        $this->assertStringContainsString('môn dưới mức đạt: Hóa học 4,5', $text);
        $this->assertStringContainsString('giảm điểm so với học kỳ trước: 2', $text);
        $this->assertStringContainsString('môn nhận xét chưa đạt: Thể dục', $text);
        $this->assertStringContainsString('rèn luyện: Tốt', $text);
        $this->assertStringNotContainsString('Bi Mat', $text);
        $this->assertStringNotContainsString('HS-SECRET', $text);
    }

    public function test_facts_null_khi_chua_co_diem(): void
    {
        $row = ['cells' => [], 'comments' => [], 'overall' => null, 'provisional' => false, 'rating' => null];

        $this->assertNull(CommentFacts::describe($row, [], [], 0, null));
    }

    public function test_parse_reply_chiu_duoc_khung_json_va_bo_khoa_thieu(): void
    {
        $raw = "```json\n{\"1\": \" Em chăm   chỉ. \", \"2\": 5, \"3\": \"\"}\n```";

        $this->assertSame([1 => 'Em chăm chỉ.'], CommentSuggestionService::parseReply($raw, [1, 2, 3]));
    }

    public function test_parse_reply_sai_dinh_dang_bi_tu_choi(): void
    {
        $this->failsWithComment(fn () => CommentSuggestionService::parseReply('khong phai json', [1]));
        $this->failsWithComment(fn () => CommentSuggestionService::parseReply('{"9": "x"}', [1]));
    }

    public function test_generate_gui_so_lieu_an_danh_va_tra_nhan_xet_theo_thu_tu(): void
    {
        $fake = new FakeAiClient('{"1": "Nhận xét một.", "2": "Nhận xét hai."}');

        $result = $this->service($fake)->generate([1 => 'ĐTB chung 7,2', 2 => 'ĐTB chung 5,5'], 1);

        $this->assertSame([1 => 'Nhận xét một.', 2 => 'Nhận xét hai.'], $result);
        $this->assertCount(1, $fake->calls);
        $this->assertStringContainsString('HS1: ĐTB chung 7,2', $fake->calls[0]['messages'][0]->content);
        $this->assertStringContainsString('HS2: ĐTB chung 5,5', $fake->calls[0]['messages'][0]->content);
    }

    public function test_generate_loi_ai_thanh_validation(): void
    {
        $fake = new FakeAiClient(AiException::notConfigured());

        $this->failsWithComment(fn () => $this->service($fake)->generate([1 => 'ĐTB chung 7,2'], 1));
    }

    public function test_suggest_ai_tat_thi_bi_chan_va_khong_goi_ai(): void
    {
        $a = $this->student('HS001');
        $fake = new FakeAiClient();

        $this->failsWithComment(fn () => $this->service($fake)->suggest($this->teacherUser, $this->class, $this->semester, [$a->id]));
        $this->assertSame([], $fake->calls);
    }

    public function test_suggest_giao_vien_khac_bi_tu_choi(): void
    {
        $this->enableAi();
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);
        $this->service(new FakeAiClient())->suggest($other, $this->class, $this->semester, [$a->id]);
    }

    public function test_suggest_kiem_tra_danh_sach_hoc_sinh(): void
    {
        $this->enableAi();
        $fake = new FakeAiClient();
        $service = $this->service($fake);
        $ids = [];
        for ($i = 1; $i <= CommentSuggestionService::MAX_PER_CALL + 1; $i++) {
            $ids[] = $this->student('HS10'.$i)->id;
        }
        $outside = $this->student('HS900', false);

        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->class, $this->semester, []));
        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->class, $this->semester, $ids));
        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->class, $this->semester, [$outside->id]));
        $this->assertSame([], $fake->calls);
    }

    public function test_suggest_em_chua_co_diem_cong_bo_thi_bo_qua_va_khong_goi_ai(): void
    {
        $this->enableAi();
        $a = $this->student('HS001');
        $fake = new FakeAiClient('{"1": "Không được gọi."}');

        $result = $this->service($fake)->suggest($this->teacherUser, $this->class, $this->semester, [$a->id]);

        $this->assertSame([], $result);
        $this->assertSame([], $fake->calls);
    }
}
