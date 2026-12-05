<?php

namespace Tests\Feature\Scores;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Thẻ 11 nhóm 6b: lưu và xóa ô điểm trả JSON khi gửi Accept: application/json, trang bảng điểm nạp score-sheet.js.
 * Request thường (redirect) đã có TeacherScoreControllerTest lo.
 */
class TeacherScoreSheetJsonTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private TeachingAssignment $assignment;

    private Student $student;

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

        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $this->class = $this->classNamed('12A1');

        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 70]);

        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $this->math->id,
        ]);

        $this->student = $this->studentIn($this->class, 'HS001');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    private function studentIn(SchoolClass $class, string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function scoreOf(Student $student, int $seq = 1, string $value = '7.00', ScoreStatus $status = ScoreStatus::Draft): Score
    {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $this->math->id,
            'semester_id' => $this->semester->id,
            'type' => ScoreType::Regular,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'student_id' => $this->student->id,
            'subject_id' => $this->math->id,
            'semester_id' => $this->semester->id,
            'type' => ScoreType::Regular->value,
            'seq' => 1,
            'value' => '8,5',
        ], $override);
    }

    private function storeUrl(): string
    {
        return route('teacher.scores.store', $this->assignment);
    }

    private function sheet(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $this->semester->id]))
            ->assertOk();
    }

    // ---------------------------------------------------------------- lưu

    public function test_luu_o_diem_tra_json_gom_gia_tri_dau_phay_duong_dan_xoa_va_so_diem_nhap(): void
    {
        $response = $this->actingAs($this->teacherUser)->postJson($this->storeUrl(), $this->payload());

        $score = Score::query()->sole();

        $response->assertOk()->assertExactJson([
            'message' => 'Đã lưu điểm.',
            'value' => '8,5',
            'delete_url' => route('teacher.scores.destroy', [$this->assignment, $score], false),
            'draft_count' => 1,
        ]);
        $this->assertSame('8.50', $score->value);
    }

    public function test_sua_o_da_co_tra_gia_tri_moi_bo_so_khong_thua(): void
    {
        $this->scoreOf($this->student, 1, '6.00');

        $this->actingAs($this->teacherUser)
            ->postJson($this->storeUrl(), $this->payload(['value' => '9']))
            ->assertOk()
            ->assertJson(['value' => '9', 'draft_count' => 1]);

        $this->assertSame(1, Score::query()->count());
    }

    public function test_so_diem_nhap_chi_dem_hoc_sinh_cua_lop(): void
    {
        $outsider = $this->studentIn($this->classNamed('12A2'), 'HS900');
        $this->scoreOf($outsider);

        $this->actingAs($this->teacherUser)
            ->postJson($this->storeUrl(), $this->payload())
            ->assertOk()
            ->assertJson(['draft_count' => 1]);
    }

    public function test_diem_sai_khuon_dang_tra_422_json_va_khong_luu(): void
    {
        $this->actingAs($this->teacherUser)
            ->postJson($this->storeUrl(), $this->payload(['value' => '11']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('value');

        $this->assertSame(0, Score::query()->count());
    }

    public function test_diem_da_cong_bo_thi_json_tra_403(): void
    {
        $this->scoreOf($this->student, 1, '6.00', ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->postJson($this->storeUrl(), $this->payload(['value' => '9']))
            ->assertForbidden();

        $this->assertSame('6.00', Score::query()->sole()->value);
    }

    // ---------------------------------------------------------------- xóa

    public function test_xoa_diem_nhap_tra_json_va_so_diem_nhap_con_lai(): void
    {
        $score = $this->scoreOf($this->student, 1);
        $this->scoreOf($this->student, 2);

        $this->actingAs($this->teacherUser)
            ->deleteJson(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertOk()
            ->assertExactJson(['message' => 'Đã xóa điểm nháp.', 'draft_count' => 1]);

        $this->assertSame(1, Score::query()->count());
    }

    public function test_xoa_diem_da_cong_bo_thi_json_tra_403(): void
    {
        $score = $this->scoreOf($this->student, 1, '7.00', ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->deleteJson(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertForbidden();

        $this->assertSame(1, Score::query()->count());
    }

    // ---------------------------------------------------------------- trang bảng điểm

    public function test_bang_diem_mo_duoc_nap_score_sheet_js_va_co_vung_trang_thai(): void
    {
        $content = $this->sheet()->getContent();

        $this->assertStringContainsString('js/score-sheet.js', $content);
        $this->assertStringContainsString('data-score-table', $content);
        $this->assertStringContainsString('data-score-status', $content);
    }

    public function test_hoc_ky_da_khoa_thi_khong_nap_score_sheet_js(): void
    {
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $content = $this->sheet()->getContent();

        $this->assertStringNotContainsString('js/score-sheet.js', $content);
        $this->assertStringNotContainsString('data-score-table', $content);
    }

    public function test_co_diem_nhap_thi_co_khung_cong_bo_con_khong_co_thi_co_loi_nhac_an(): void
    {
        $this->assertStringContainsString('data-draft-reload', $this->sheet()->getContent());
        $this->assertStringNotContainsString('data-draft-form', $this->sheet()->getContent());

        $this->scoreOf($this->student);

        $this->assertStringContainsString('data-draft-form', $this->sheet()->getContent());
        $this->assertStringNotContainsString('data-draft-reload', $this->sheet()->getContent());
    }
}