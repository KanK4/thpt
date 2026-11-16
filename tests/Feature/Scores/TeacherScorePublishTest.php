<?php

namespace Tests\Feature\Scores;

use App\Enums\ScoreAuditAction;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\ScoreAuditLog;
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
 * Công bố điểm theo lô và thu hồi công bố qua HTTP thật: route, EnsureRole, can:view,assignment,
 * ScorePolicy (trong ScorePublishService), controller và view.
 */
class TeacherScorePublishTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private Teacher $teacher;

    private TeachingAssignment $assignment;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->year = $this->academicYear('2026-2027', '2026-09-05', '2027-05-31', true);
        $this->semester = $this->semesterOf($this->year, 1, '2026-09-05', '2027-01-15');

        $this->class = $this->classNamed('12A1', $this->year);
        $this->math = $this->subject('TOAN');

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->assignment = $this->assign($this->teacher, $this->class, $this->math);

        $this->student = $this->student('HS001', $this->class, $this->year);
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function academicYear(string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_current' => $current,
        ]);
    }

    private function semesterOf(AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    private function classNamed(string $name, AcademicYear $year, int $gradeLevel = 12): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $name,
            'grade_level' => $gradeLevel,
        ]);
    }

    private function subject(string $code): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);

        SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);

        return $subject;
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function assign(Teacher $teacher, SchoolClass $class, Subject $subject): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);
    }

    private function student(string $code, SchoolClass $class, AcademicYear $year): Student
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
            'academic_year_id' => $year->id,
        ]);

        return $student;
    }

    private function scoreOf(
        Student $student,
        Subject $subject,
        ScoreType $type = ScoreType::Regular,
        int $seq = 1,
        string $value = '7.00',
        ScoreStatus $status = ScoreStatus::Draft,
    ): Score {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
    }

    /** @return array<string, User> tài khoản không phải giáo viên, đã đổi mật khẩu */
    private function nonTeacherUsers(): array
    {
        $make = fn (string $state): User => User::factory()->passwordChanged()->{$state}()
            ->create(['school_id' => $this->school->id]);

        return ['student' => $make('student'), 'guardian' => $make('guardian'), 'admin' => $make('admin')];
    }

    private function lockSemester(): void
    {
        $this->semester->forceFill(['grades_locked_at' => now()])->save();
    }

    private function publishUrl(): string
    {
        return route('teacher.scores.publish', $this->assignment);
    }

    private function formUrl(Score $score): string
    {
        return route('teacher.scores.unpublish.form', [$this->assignment, $score]);
    }

    private function unpublishUrl(Score $score): string
    {
        return route('teacher.scores.unpublish', [$this->assignment, $score]);
    }

    private function showUrl(): string
    {
        return route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $this->semester->id]);
    }

    /** @return array<string, mixed> */
    private function publishPayload(): array
    {
        return ['semester_id' => $this->semester->id];
    }

    // ---------------------------------------------------------------- công bố theo lô

    public function test_khach_chua_dang_nhap_khong_cong_bo_duoc(): void
    {
        $this->post($this->publishUrl(), $this->publishPayload())->assertRedirect(route('login'));
    }

    public function test_giao_vien_cong_bo_diem_nhap_cua_lop(): void
    {
        $this->scoreOf($this->student, $this->math, ScoreType::Regular, 1);
        $this->scoreOf($this->student, $this->math, ScoreType::Midterm, 1, '8.00');

        $this->actingAs($this->teacherUser)
            ->post($this->publishUrl(), $this->publishPayload())
            ->assertRedirect($this->showUrl())
            ->assertSessionHas('status', 'Đã công bố 2 điểm.');

        $this->assertSame(2, Score::query()->published()->count());
        $this->assertSame(2, ScoreAuditLog::query()->where('action', ScoreAuditAction::Published->value)->count());
        $this->assertSame(
            [$this->teacherUser->id],
            ScoreAuditLog::query()->pluck('changed_by')->unique()->values()->all(),
        );
    }

    public function test_khong_co_diem_nhap_thi_bao_khong_co_gi_de_cong_bo(): void
    {
        $this->actingAs($this->teacherUser)
            ->post($this->publishUrl(), $this->publishPayload())
            ->assertRedirect($this->showUrl())
            ->assertSessionHas('status', 'Không có điểm nháp nào để công bố.');

        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_cong_bo_khong_dung_den_diem_cua_hoc_sinh_lop_khac(): void
    {
        $outsider = $this->student('HS900', $this->classNamed('12A2', $this->year), $this->year);
        $other = $this->scoreOf($outsider, $this->math);

        $this->actingAs($this->teacherUser)->post($this->publishUrl(), $this->publishPayload());

        $this->assertSame(ScoreStatus::Draft, $other->fresh()->status);
    }

    public function test_giao_vien_khac_khong_cong_bo_duoc(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $this->scoreOf($this->student, $this->math);

        $this->actingAs($otherUser)->post($this->publishUrl(), $this->publishPayload())->assertForbidden();

        $this->assertSame(0, Score::query()->published()->count());
    }

    public function test_vai_tro_khac_giao_vien_khong_cong_bo_duoc(): void
    {
        $this->scoreOf($this->student, $this->math);

        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)->post($this->publishUrl(), $this->publishPayload())->assertForbidden();
        }

        $this->assertSame(0, Score::query()->published()->count());
    }

    public function test_hoc_ky_da_khoa_thi_khong_cong_bo_duoc(): void
    {
        $this->scoreOf($this->student, $this->math);
        $this->lockSemester();

        $this->actingAs($this->teacherUser)->post($this->publishUrl(), $this->publishPayload())->assertForbidden();

        $this->assertSame(0, Score::query()->published()->count());
    }

    public function test_hoc_ky_ngoai_danh_sach_thi_404_khi_cong_bo(): void
    {
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $foreign = $this->semesterOf($oldYear, 1, '2025-09-05', '2026-01-15');

        $this->actingAs($this->teacherUser)
            ->post($this->publishUrl(), ['semester_id' => $foreign->id])
            ->assertNotFound();
    }

    public function test_thieu_hoc_ky_thi_bao_loi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post($this->publishUrl(), [])
            ->assertSessionHasErrors('semester_id');
    }

    // ---------------------------------------------------------------- bảng điểm hiện nút

    public function test_bang_diem_hien_nut_cong_bo_khi_co_diem_nhap(): void
    {
        $this->scoreOf($this->student, $this->math);

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', $this->assignment))
            ->assertOk()
            ->assertSee('Công bố 1 điểm nháp', false)
            ->assertSee($this->publishUrl(), false);
    }

    public function test_bang_diem_khong_hien_nut_cong_bo_khi_khong_co_diem_nhap(): void
    {
        $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', $this->assignment))
            ->assertOk()
            ->assertDontSee($this->publishUrl(), false);
    }

    public function test_bang_diem_hien_nut_thu_hoi_cho_diem_da_cong_bo(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', $this->assignment))
            ->assertOk()
            ->assertSee($this->formUrl($score), false);
    }

    public function test_hoc_ky_da_khoa_thi_khong_hien_nut_cong_bo_va_thu_hoi(): void
    {
        $published = $this->scoreOf($this->student, $this->math, ScoreType::Regular, 1, status: ScoreStatus::Published);
        $this->scoreOf($this->student, $this->math, ScoreType::Regular, 2);
        $this->lockSemester();

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', $this->assignment))
            ->assertOk()
            ->assertDontSee($this->publishUrl(), false)
            ->assertDontSee($this->formUrl($published), false);
    }

    // ---------------------------------------------------------------- trang nhập lý do thu hồi

    public function test_trang_thu_hoi_mo_duoc_voi_diem_da_cong_bo(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->get($this->formUrl($score))
            ->assertOk()
            ->assertViewIs('teacher.scores.unpublish')
            ->assertSee($this->unpublishUrl($score), false);
    }

    public function test_trang_thu_hoi_403_voi_diem_nhap(): void
    {
        $score = $this->scoreOf($this->student, $this->math);

        $this->actingAs($this->teacherUser)->get($this->formUrl($score))->assertForbidden();
    }

    public function test_trang_thu_hoi_403_voi_giao_vien_khac(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($otherUser)->get($this->formUrl($score))->assertForbidden();
    }

    public function test_trang_thu_hoi_404_voi_diem_cua_mon_khac(): void
    {
        $score = $this->scoreOf($this->student, $this->subject('VAN'), status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)->get($this->formUrl($score))->assertNotFound();
    }

    public function test_trang_thu_hoi_404_voi_hoc_sinh_ngoai_lop(): void
    {
        $outsider = $this->student('HS900', $this->classNamed('12A2', $this->year), $this->year);
        $score = $this->scoreOf($outsider, $this->math, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)->get($this->formUrl($score))->assertNotFound();
    }

    // ---------------------------------------------------------------- thu hồi công bố

    public function test_thu_hoi_kem_ly_do_dua_diem_ve_nhap(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
            ->assertRedirect($this->showUrl())
            ->assertSessionHas('status', 'Đã thu hồi công bố, điểm quay về nháp.');

        $this->assertSame(ScoreStatus::Draft, $score->fresh()->status);

        $log = ScoreAuditLog::query()->sole();
        $this->assertSame(ScoreAuditAction::Unpublished->value, $log->action);
        $this->assertSame('Nhap nham diem', $log->reason);
        $this->assertSame($this->teacherUser->id, $log->changed_by);
    }

    public function test_thieu_hoac_sai_do_dai_ly_do_thi_bao_loi_va_giu_nguyen(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        foreach ([null, '', 'abc', '   ab   ', str_repeat('a', 256)] as $bad) {
            $this->actingAs($this->teacherUser)
                ->post($this->unpublishUrl($score), ['reason' => $bad])
                ->assertSessionHasErrors('reason');
        }

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_thu_hoi_diem_nhap_thi_403(): void
    {
        $score = $this->scoreOf($this->student, $this->math);

        $this->actingAs($this->teacherUser)
            ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
            ->assertForbidden();

        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_thu_hoi_khi_hoc_ky_da_khoa_thi_403(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);
        $this->lockSemester();

        $this->actingAs($this->teacherUser)
            ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
            ->assertForbidden();

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    public function test_giao_vien_khac_khong_thu_hoi_duoc(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        $this->actingAs($otherUser)
            ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
            ->assertForbidden();

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    public function test_vai_tro_khac_giao_vien_khong_thu_hoi_duoc(): void
    {
        $score = $this->scoreOf($this->student, $this->math, status: ScoreStatus::Published);

        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)
                ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
                ->assertForbidden();
        }

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    public function test_thu_hoi_diem_cua_mon_khac_hoac_hoc_sinh_ngoai_lop_thi_404(): void
    {
        $otherSubject = $this->scoreOf($this->student, $this->subject('VAN'), status: ScoreStatus::Published);
        $outsider = $this->student('HS900', $this->classNamed('12A2', $this->year), $this->year);
        $otherClass = $this->scoreOf($outsider, $this->math, status: ScoreStatus::Published);

        foreach ([$otherSubject, $otherClass] as $score) {
            $this->actingAs($this->teacherUser)
                ->post($this->unpublishUrl($score), ['reason' => 'Nhap nham diem'])
                ->assertNotFound();

            $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
        }
    }
}
