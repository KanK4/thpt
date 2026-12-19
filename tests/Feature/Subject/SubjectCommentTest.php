<?php

namespace Tests\Feature\Subject;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\CommentResult;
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
use App\Services\Ai\AiException;
use App\Services\Ai\FakeAiClient;
use App\Services\Subject\SubjectCommentService;
use App\Services\Subject\SubjectCommentSuggestionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

/** Nhận xét môn của giáo viên bộ môn (nhóm H4a): lưu, quyền, khóa học kỳ, AI gợi ý ẩn danh và không tự lưu. Không gọi mạng. */
class SubjectCommentTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private Semester $hk2;

    private User $teacherUser;

    private Teacher $teacher;

    private SchoolClass $class;

    private Subject $math;

    private TeachingAssignment $assignment;

    private Student $a;

    private Student $b;

    private Student $c;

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
        $this->hk2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => null,
        ]);

        $this->math = $this->subject('TOAN', 'Mon Toan Thu', SubjectType::Scored);
        $this->assignment = $this->assign($this->math);

        $this->a = $this->studentIn('HS001');
        $this->b = $this->studentIn('HS002');
        $this->c = $this->studentIn('HS003');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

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

    private function subject(string $code, string $name, SubjectType $type): Subject
    {
        $subject = Subject::create([
            'school_id' => $this->school->id, 'code' => $code, 'name' => $name,
            'type' => $type, 'is_elective' => false,
        ]);

        if ($type === SubjectType::Scored) {
            SubjectLevel::forceCreate(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => 35]);
        }

        return $subject;
    }

    private function assign(Subject $subject): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id, 'subject_id' => $subject->id,
        ]);
    }

    private function studentIn(string $code, bool $inClass = true): Student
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

    /** Đủ 2 TX, GK, CK cùng một giá trị nên ĐTB môn đúng bằng giá trị đó. */
    private function give(Student $student, Semester $semester, string $value, ?Subject $subject = null): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            Score::create([
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'subject_id' => ($subject ?? $this->math)->id,
                'semester_id' => $semester->id,
                'type' => $type,
                'seq' => $seq,
                'value' => $value,
                'score_date' => '2026-10-01',
                'status' => ScoreStatus::Published,
                'published_at' => now(),
            ]);
        }
    }

    private function comment(Subject $subject, Student $student, CommentOutcome $result, ScoreStatus $status): void
    {
        CommentResult::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
            'semester_id' => $this->hk1->id, 'result' => $result, 'status' => $status,
        ]);
    }

    private function enableAi(): void
    {
        Setting::forceCreate([
            'school_id' => $this->school->id,
            'setting_key' => config('ai.enabled_key'),
            'setting_value' => '1',
        ]);
    }

    private function saver(): SubjectCommentService
    {
        return $this->app->make(SubjectCommentService::class);
    }

    private function suggester(FakeAiClient $fake): SubjectCommentSuggestionService
    {
        $this->app->instance(AiClient::class, $fake);

        return $this->app->make(SubjectCommentSuggestionService::class);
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

    // ---------------------------------------------------------------- lưu và đọc

    public function test_luu_cap_nhat_va_xoa_khi_de_trong(): void
    {
        $saved = $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1, [
            $this->a->id => '  Em học đều.  ',
            $this->b->id => 'Em cần luyện thêm.',
        ]);

        $this->assertSame(2, $saved);
        $this->assertSame('Em học đều.', SubjectComment::where('student_id', $this->a->id)->value('content'));

        $saved = $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1, [
            $this->a->id => 'Em tiến bộ rõ rệt.',
            $this->b->id => '   ',
        ]);

        $this->assertSame(1, $saved);
        $this->assertSame(1, SubjectComment::count());
        $this->assertSame('Em tiến bộ rõ rệt.', SubjectComment::where('student_id', $this->a->id)->value('content'));

        $logs = ActivityLog::where('action', SubjectCommentService::ACTION_SAVED)->get();
        $this->assertCount(2, $logs);
        $this->assertSame($this->assignment->id, (int) $logs->first()->subject_id);
        $this->assertSame('teaching_assignment', $logs->first()->subject_type);
    }

    public function test_nhan_xet_la_rieng_tung_mon_va_tung_hoc_ky(): void
    {
        $physics = $this->subject('LY', 'Mon Ly Thu', SubjectType::Scored);
        $physicsAssignment = $this->assign($physics);

        $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1, [$this->a->id => 'Nhận xét Toán HK1']);
        $this->saver()->save($this->teacherUser, $physicsAssignment, $this->hk1, [$this->a->id => 'Nhận xét Lý HK1']);
        $this->saver()->save($this->teacherUser, $this->assignment, $this->hk2, [$this->a->id => 'Nhận xét Toán HK2']);

        $this->assertSame(3, SubjectComment::count());

        $rows = $this->saver()->forAssignment($this->assignment, $this->hk1);
        $this->assertCount(3, $rows);
        $this->assertSame('Nhận xét Toán HK1', $rows[0]['comment']->content);
        $this->assertNull($rows[1]['comment']);

        $lyRows = $this->saver()->forAssignment($physicsAssignment, $this->hk1);
        $this->assertSame('Nhận xét Lý HK1', $lyRows[0]['comment']->content);

        $hk2Rows = $this->saver()->forAssignment($this->assignment, $this->hk2);
        $this->assertSame('Nhận xét Toán HK2', $hk2Rows[0]['comment']->content);
    }

    public function test_giao_vien_khac_khong_duoc_luu(): void
    {
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);
        $this->saver()->save($other, $this->assignment, $this->hk1, [$this->a->id => 'Nhận xét']);
    }

    public function test_hoc_ky_da_khoa_diem_thi_khong_luu(): void
    {
        $this->hk1->forceFill(['grades_locked_at' => now()])->save();

        $this->failsWithComment(fn () => $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1->fresh(), [$this->a->id => 'Nhận xét']));
        $this->assertSame(0, SubjectComment::count());
    }

    public function test_hoc_sinh_ngoai_lop_va_nhan_xet_qua_dai_khong_luu_gi(): void
    {
        $outside = $this->studentIn('HS900', false);

        $this->failsWithComment(fn () => $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1, [
            $this->a->id => 'Hợp lệ',
            $outside->id => 'Ngoài lớp',
        ]));

        $this->failsWithComment(fn () => $this->saver()->save($this->teacherUser, $this->assignment, $this->hk1, [
            $this->a->id => str_repeat('a', SubjectCommentService::MAX_LENGTH + 1),
        ]));

        $this->assertSame(0, SubjectComment::count());
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_bi_tu_choi(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $old = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $otherYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->saver()->forAssignment($this->assignment, $old);
    }

    // ---------------------------------------------------------------- số liệu ẩn danh

    public function test_facts_mon_tinh_diem_an_danh_va_co_xu_huong(): void
    {
        $row = [
            'student' => new Student(['full_name' => 'Nguyen Van Bi Mat', 'student_code' => 'HS-SECRET-77']),
            'cells' => [7 => ['average' => '6.5', 'provisional' => true, 'below' => false]],
            'comments' => [],
        ];

        $text = SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, '8.0');

        $this->assertStringContainsString('ĐTB môn Toán 6,5 (tạm tính)', $text);
        $this->assertStringContainsString('mức: đạt trở lên', $text);
        $this->assertStringContainsString('giảm 1,5 (học kỳ trước 8,0)', $text);
        $this->assertStringNotContainsString('Bi Mat', $text);
        $this->assertStringNotContainsString('HS-SECRET', $text);

        $this->assertStringContainsString('chưa có dữ liệu', SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, null));
        $this->assertStringContainsString('tăng 0,5 (học kỳ trước 6,0)', SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, '6.0'));
        $this->assertStringContainsString('không đổi', SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, '6.5'));

        $row['cells'][7] = ['average' => '4.5', 'provisional' => false, 'below' => true];
        $this->assertStringContainsString('mức: dưới mức đạt', SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, null));
    }

    public function test_facts_mon_nhan_xet_va_null_khi_chua_co_du_lieu(): void
    {
        $row = ['cells' => [], 'comments' => [9 => false, 10 => true]];

        $this->assertSame('môn nhận xét Thể dục: Chưa đạt', SubjectCommentSuggestionService::describe($row, 9, 'Thể dục', true, null));
        $this->assertSame('môn nhận xét Âm nhạc: Đạt', SubjectCommentSuggestionService::describe($row, 10, 'Âm nhạc', true, null));
        $this->assertNull(SubjectCommentSuggestionService::describe($row, 11, 'Mỹ thuật', true, null));
        $this->assertNull(SubjectCommentSuggestionService::describe($row, 7, 'Toán', false, null));
    }

    // ---------------------------------------------------------------- AI gợi ý

    public function test_generate_gui_so_lieu_an_danh_va_tra_nhan_xet_theo_thu_tu(): void
    {
        $fake = new FakeAiClient('{"1": "Nhận xét một.", "2": "Nhận xét hai."}');

        $result = $this->suggester($fake)->generate([1 => 'ĐTB môn Toán 7,5', 2 => 'ĐTB môn Toán 5,5'], 'Toán', 1);

        $this->assertSame([1 => 'Nhận xét một.', 2 => 'Nhận xét hai.'], $result);
        $this->assertCount(1, $fake->calls);
        $this->assertStringContainsString('HS1: ĐTB môn Toán 7,5', $fake->calls[0]['messages'][0]->content);
        $this->assertStringContainsString('HS2: ĐTB môn Toán 5,5', $fake->calls[0]['messages'][0]->content);
    }

    public function test_generate_loi_ai_thanh_validation(): void
    {
        $fake = new FakeAiClient(AiException::notConfigured());

        $this->failsWithComment(fn () => $this->suggester($fake)->generate([1 => 'ĐTB môn Toán 7,5'], 'Toán', 1));
    }

    public function test_suggest_ai_tat_thi_bi_chan_va_khong_goi_ai(): void
    {
        $fake = new FakeAiClient();

        $this->failsWithComment(fn () => $this->suggester($fake)->suggest($this->teacherUser, $this->assignment, $this->hk1, [$this->a->id]));
        $this->assertSame([], $fake->calls);
    }

    public function test_suggest_giao_vien_khac_bi_tu_choi(): void
    {
        $this->enableAi();
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);
        $this->suggester(new FakeAiClient())->suggest($other, $this->assignment, $this->hk1, [$this->a->id]);
    }

    public function test_suggest_kiem_tra_danh_sach_hoc_sinh(): void
    {
        $this->enableAi();
        $fake = new FakeAiClient();
        $service = $this->suggester($fake);

        $ids = [];
        for ($i = 1; $i <= SubjectCommentSuggestionService::MAX_PER_CALL + 1; $i++) {
            $ids[] = $this->studentIn('HS10'.$i)->id;
        }
        $outside = $this->studentIn('HS900', false);

        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->assignment, $this->hk1, []));
        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->assignment, $this->hk1, $ids));
        $this->failsWithComment(fn () => $service->suggest($this->teacherUser, $this->assignment, $this->hk1, [$outside->id]));
        $this->assertSame([], $fake->calls);
    }

    public function test_suggest_em_chua_co_diem_cong_bo_thi_bo_qua_va_khong_goi_ai(): void
    {
        $this->enableAi();
        $fake = new FakeAiClient('{"1": "Không được gọi."}');

        $result = $this->suggester($fake)->suggest($this->teacherUser, $this->assignment, $this->hk1, [$this->a->id]);

        $this->assertSame([], $result);
        $this->assertSame([], $fake->calls);
    }

    public function test_suggest_chi_goi_y_khong_luu_va_ghep_dung_hoc_sinh(): void
    {
        $this->enableAi();
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->b, $this->hk1, '4.00');
        // Em C chưa có điểm công bố nên bị bỏ qua và không chiếm số thứ tự.
        $fake = new FakeAiClient('{"1": "Nhận xét cho A.", "2": "Nhận xét cho B."}');

        $result = $this->suggester($fake)->suggest($this->teacherUser, $this->assignment, $this->hk1, [$this->a->id, $this->b->id, $this->c->id]);

        $this->assertSame([(int) $this->a->id => 'Nhận xét cho A.', (int) $this->b->id => 'Nhận xét cho B.'], $result);
        $this->assertSame(0, SubjectComment::count());

        $this->assertCount(1, $fake->calls);
        $prompt = $fake->calls[0]['messages'][0]->content;
        $this->assertStringContainsString('HS1: ĐTB môn Mon Toan Thu 8,0', $prompt);
        $this->assertStringContainsString('HS2: ĐTB môn Mon Toan Thu 4,0', $prompt);
        $this->assertStringContainsString('dưới mức đạt', $prompt);
        $this->assertStringNotContainsString('HS3', $prompt);
        $this->assertStringNotContainsString('Hoc sinh', $prompt);
        $this->assertStringNotContainsString('HS001', $prompt);
    }

    public function test_suggest_ghi_xu_huong_so_voi_hoc_ky_truoc(): void
    {
        $this->enableAi();
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->a, $this->hk2, '6.50');
        $fake = new FakeAiClient('{"1": "Nhận xét."}');

        $this->suggester($fake)->suggest($this->teacherUser, $this->assignment, $this->hk2, [$this->a->id]);

        $this->assertStringContainsString('giảm 1,5 (học kỳ trước 8,0)', $fake->calls[0]['messages'][0]->content);
    }

    public function test_eligible_chi_gom_em_co_diem_cong_bo_cua_dung_mon(): void
    {
        $physics = $this->subject('LY', 'Mon Ly Thu', SubjectType::Scored);
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->b, $this->hk1, '3.00', $physics);

        $ids = $this->suggester(new FakeAiClient())->eligibleStudentIds($this->assignment, $this->hk1);

        $this->assertSame([(int) $this->a->id], $ids);
    }

    public function test_mon_nhan_xet_goi_y_theo_ket_qua_da_cong_bo(): void
    {
        $this->enableAi();
        $pe = $this->subject('GDTC', 'Mon The Duc', SubjectType::Commented);
        $peAssignment = $this->assign($pe);

        $this->comment($pe, $this->a, CommentOutcome::Pass, ScoreStatus::Published);
        $this->comment($pe, $this->b, CommentOutcome::Fail, ScoreStatus::Published);
        $this->comment($pe, $this->c, CommentOutcome::Pass, ScoreStatus::Draft);

        $fake = new FakeAiClient('{"1": "Nhận xét A.", "2": "Nhận xét B."}');
        $service = $this->suggester($fake);

        $this->assertSame([(int) $this->a->id, (int) $this->b->id], $service->eligibleStudentIds($peAssignment, $this->hk1));

        $result = $service->suggest($this->teacherUser, $peAssignment, $this->hk1, [$this->a->id, $this->b->id, $this->c->id]);

        $this->assertSame([(int) $this->a->id => 'Nhận xét A.', (int) $this->b->id => 'Nhận xét B.'], $result);
        $prompt = $fake->calls[0]['messages'][0]->content;
        $this->assertStringContainsString('môn nhận xét Mon The Duc: Đạt', $prompt);
        $this->assertStringContainsString('môn nhận xét Mon The Duc: Chưa đạt', $prompt);
    }
}
