<?php

namespace Tests\Feature\Subject;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\CommentResult;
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
use App\Services\Subject\SubjectExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Xuất CSV điểm môn của giáo viên bộ môn (nhóm H3). */
class SubjectExportTest extends TestCase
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

    private function studentIn(string $code): Student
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

    /** Đủ 2 TX, GK, CK cùng một giá trị nên ĐTB môn đúng bằng giá trị đó. */
    private function give(Student $student, Semester $semester, string $value, ?Subject $subject = null): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            $this->score($student, $semester, $type, $seq, $value, ScoreStatus::Published, $subject);
        }
    }

    private function score(Student $student, Semester $semester, ScoreType $type, int $seq, string $value, ScoreStatus $status, ?Subject $subject = null): void
    {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => ($subject ?? $this->math)->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    private function comment(Subject $subject, Student $student, CommentOutcome $result, ScoreStatus $status): void
    {
        CommentResult::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
            'semester_id' => $this->hk1->id, 'result' => $result, 'status' => $status,
        ]);
    }

    private function url(TeachingAssignment $assignment, array $extra = []): string
    {
        return route('teacher.subject.export', ['assignment' => $assignment->id, 'semester' => $this->hk1->id] + $extra);
    }

    private function body(TeachingAssignment $assignment, array $extra = []): string
    {
        return $this->actingAs($this->teacherUser)->get($this->url($assignment, $extra))->assertOk()->streamedContent();
    }

    private function lineOf(string $body, string $code): string
    {
        foreach (preg_split('/\r\n|\n/', $body) as $line) {
            if (str_starts_with(ltrim($line, "\xEF\xBB\xBF"), $code.',')) {
                return $line;
            }
        }

        $this->fail("Không thấy dòng của {$code} trong CSV.");
    }

    public function test_tai_csv_mon_tinh_diem_chi_dung_diem_da_cong_bo(): void
    {
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->b, $this->hk1, '4.00');
        // Điểm nháp rất thấp của em A phải bị bỏ qua.
        $this->score($this->a, $this->hk1, ScoreType::Regular, 3, '0.00', ScoreStatus::Draft);

        $response = $this->actingAs($this->teacherUser)->get($this->url($this->assignment))->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('diem-mon-toan-thu-12a1-hk1.csv', (string) $response->headers->get('Content-Disposition'));

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('"Mã học sinh","Họ và tên","ĐTB môn","Ghi chú"', $body);

        $this->assertStringContainsString('8,0', $this->lineOf($body, 'HS001'));
        $this->assertStringNotContainsString('Dưới mức đạt', $this->lineOf($body, 'HS001'));
        $this->assertStringContainsString('4,0', $this->lineOf($body, 'HS002'));
        $this->assertStringContainsString('Dưới mức đạt', $this->lineOf($body, 'HS002'));
        $this->assertStringContainsString('Chưa có điểm', $this->lineOf($body, 'HS003'));
    }

    public function test_khong_lo_mon_khac_hay_diem_tong_ket(): void
    {
        $physics = $this->subject('LY', 'Mon Ly Thu', SubjectType::Scored);
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->a, $this->hk1, '3.00', $physics);

        $body = $this->body($this->assignment);

        $this->assertStringNotContainsString('Mon Ly Thu', $body);
        $this->assertStringNotContainsString('ĐTB chung', $body);
        $this->assertStringNotContainsString('Xếp loại', $body);
        $this->assertStringContainsString('8,0', $this->lineOf($body, 'HS001'));
    }

    public function test_mon_chua_co_diem_nao_thi_khong_xuat_mon_khac(): void
    {
        $physics = $this->subject('LY', 'Mon Ly Thu', SubjectType::Scored);
        $physicsAssignment = $this->assign($physics);
        $this->give($this->a, $this->hk1, '8.00');

        $body = $this->body($physicsAssignment);

        $this->assertStringContainsString('Chưa có điểm', $this->lineOf($body, 'HS001'));
        $this->assertStringNotContainsString('8,0', $body);
    }

    public function test_mon_nhan_xet_xuat_dat_chua_dat_va_chua_co(): void
    {
        $subject = $this->subject('GDTC', 'Mon The Duc', SubjectType::Commented);
        $assignment = $this->assign($subject);

        $this->comment($subject, $this->a, CommentOutcome::Pass, ScoreStatus::Published);
        $this->comment($subject, $this->b, CommentOutcome::Fail, ScoreStatus::Published);
        $this->comment($subject, $this->c, CommentOutcome::Pass, ScoreStatus::Draft);

        $body = $this->body($assignment);

        $this->assertStringContainsString('"Mã học sinh","Họ và tên","Kết quả"', $body);
        $this->assertStringEndsWith(',Đạt', trim($this->lineOf($body, 'HS001')));
        $this->assertStringContainsString('"Chưa đạt"', $this->lineOf($body, 'HS002'));
        $this->assertStringContainsString('"Chưa có"', $this->lineOf($body, 'HS003'));
    }

    public function test_tai_csv_ca_nam_va_hoc_ky_la_khong_loi(): void
    {
        $this->give($this->a, $this->hk1, '8.00');
        $this->give($this->a, $this->hk2, '6.50');

        $year = $this->actingAs($this->teacherUser)->get($this->url($this->assignment, ['period' => 'year']))->assertOk();
        $this->assertStringContainsString('ca-nam', (string) $year->headers->get('Content-Disposition'));
        $this->assertStringContainsString('7,0', $this->lineOf($year->streamedContent(), 'HS001'));

        $this->get($this->url($this->assignment, ['semester' => 999999]))->assertOk();
    }

    public function test_service_tao_dong_csv_va_chong_injection(): void
    {
        $student = (object) ['student_code' => '=HS1', 'full_name' => '@Nguyen'];
        $matrix = [
            'subjects' => [1 => 'Toán'],
            'comment_subjects' => [2 => 'Thể dục'],
            'rows' => [[
                'student' => $student,
                'cells' => [1 => ['average' => '7.5', 'provisional' => true, 'below' => false]],
                'comments' => [2 => false],
                'overall' => '7.5',
                'provisional' => true,
                'rating' => null,
            ]],
        ];

        $service = new SubjectExportService();

        $scored = $service->rows($matrix, 1, false);
        $this->assertSame(['Mã học sinh', 'Họ và tên', 'ĐTB môn', 'Ghi chú'], $scored[0]);
        $this->assertSame(["'=HS1", "'@Nguyen", '7,5*', ''], $scored[1]);

        $commented = $service->rows($matrix, 2, true);
        $this->assertSame(['Mã học sinh', 'Họ và tên', 'Kết quả'], $commented[0]);
        $this->assertSame(["'=HS1", "'@Nguyen", 'Chưa đạt'], $commented[1]);

        $missing = $service->rows($matrix, 99, false);
        $this->assertSame(["'=HS1", "'@Nguyen", '', 'Chưa có điểm'], $missing[1]);
    }

    public function test_trang_nhap_diem_co_nut_xuat_csv(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.subject.export', $this->assignment->id), false)
            ->assertSee('Xuất CSV');
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        [$other] = $this->teacher('GV002');
        $url = $this->url($this->assignment);

        $this->actingAs($other)->get($url)->assertForbidden();

        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->get($url)->assertRedirect(route('login'));
    }
}
