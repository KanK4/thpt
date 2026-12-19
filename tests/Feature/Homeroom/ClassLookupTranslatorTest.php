<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\FakeAiClient;
use App\Services\Homeroom\ClassLookupTranslator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** AI dịch câu hỏi thành bộ lọc (nhóm G2a): ẩn danh, chỉ lọc sạch JSON, lỗi và quyền. Không gọi mạng (FakeAiClient). */
class ClassLookupTranslatorTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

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

    private function enableAi(): void
    {
        Setting::forceCreate([
            'school_id' => $this->school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => '1',
        ]);
    }

    private function service(FakeAiClient $fake): ClassLookupTranslator
    {
        $this->app->instance(AiClient::class, $fake);

        return $this->app->make(ClassLookupTranslator::class);
    }

    /** @return array<int, string> */
    private function subjects(): array
    {
        return [1 => 'Toán', 2 => 'Ngữ văn'];
    }

    private function failsWithLookup(callable $call): void
    {
        try {
            $call();
            $this->fail('Phải ném ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lookup', $e->errors());
        }
    }

    public function test_dich_cau_hoi_thanh_bo_loc_va_khong_gui_du_lieu_hoc_sinh(): void
    {
        $this->enableAi();
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => 'HS-SECRET-77',
            'full_name' => 'Nguyen Van Bi Mat', 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        $fake = new FakeAiClient('```json'."\n".'{"subject": 1, "op": "lt", "value": 5, "rating": null, "conduct": "tot", "below_any": false, "declined": false}'."\n".'```');

        $criteria = $this->service($fake)->translate($this->teacherUser, $this->class, $this->subjects(), 'Em nào Toán dưới 5 mà rèn luyện Tốt?');

        $this->assertSame(1, $criteria->subjectId);
        $this->assertSame('lt', $criteria->op);
        $this->assertSame(50, $criteria->tenths);
        $this->assertSame('tot', $criteria->conduct);

        $this->assertCount(1, $fake->calls);
        $sent = $fake->calls[0]['system']."\n".$fake->calls[0]['messages'][0]->content;
        $this->assertStringContainsString('- 1: Toán', $sent);
        $this->assertStringContainsString('Em nào Toán dưới 5', $sent);
        $this->assertStringNotContainsString('Bi Mat', $sent);
        $this->assertStringNotContainsString('HS-SECRET', $sent);
    }

    public function test_ai_tat_thi_bi_chan_va_khong_goi_ai(): void
    {
        $fake = new FakeAiClient('{"rating": "tot"}');

        $this->failsWithLookup(fn () => $this->service($fake)->translate($this->teacherUser, $this->class, $this->subjects(), 'Em xếp loại Tốt'));
        $this->assertCount(0, $fake->calls);
    }

    public function test_giao_vien_khac_bi_chan_va_khong_goi_ai(): void
    {
        $this->enableAi();
        [$other] = $this->teacher('GV002');
        $fake = new FakeAiClient('{"rating": "tot"}');

        try {
            $this->service($fake)->translate($other, $this->class, $this->subjects(), 'Em xếp loại Tốt');
            $this->fail('Phải ném AuthorizationException.');
        } catch (AuthorizationException) {
            $this->assertCount(0, $fake->calls);
        }
    }

    public function test_cau_hoi_rong_hoac_qua_dai_bi_tu_choi(): void
    {
        $this->enableAi();
        $fake = new FakeAiClient('{"rating": "tot"}');
        $service = $this->service($fake);

        $this->failsWithLookup(fn () => $service->translate($this->teacherUser, $this->class, $this->subjects(), '   '));
        $this->failsWithLookup(fn () => $service->translate($this->teacherUser, $this->class, $this->subjects(), str_repeat('a', ClassLookupTranslator::QUESTION_MAX + 1)));
        $this->assertCount(0, $fake->calls);
    }

    public function test_loi_ai_thanh_validation(): void
    {
        $this->enableAi();
        $fake = new FakeAiClient(AiException::notConfigured());

        $this->failsWithLookup(fn () => $this->service($fake)->translate($this->teacherUser, $this->class, $this->subjects(), 'Em xếp loại Tốt'));
    }

    public function test_parse_reply_loai_gia_tri_la_va_bao_loi_khi_khong_co_dieu_kien(): void
    {
        $criteria = ClassLookupTranslator::parseReply(
            '{"subject": 99, "op": "lt", "value": 5, "rating": "kha", "conduct": "xau", "sql": "DROP TABLE users"}',
            $this->subjects(),
        );

        $this->assertNull($criteria->subjectId);
        $this->assertSame('kha', $criteria->rating?->value);
        $this->assertNull($criteria->conduct);

        $this->failsWithLookup(fn () => ClassLookupTranslator::parseReply('khong phai json', $this->subjects()));
        $this->failsWithLookup(fn () => ClassLookupTranslator::parseReply('{"subject": 99, "op": "lt", "value": 5}', $this->subjects()));
    }
}
