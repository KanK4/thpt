<?php

namespace Tests\Feature\Scores;

use App\Enums\AnnouncementType;
use App\Enums\ScoreAuditAction;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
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
use App\Services\Scores\ScoreEntryService;
use App\Services\Scores\ScorePublishService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Công bố điểm theo lô và thu hồi công bố: chuyển trạng thái, ghi nhật ký, quyền, lý do.
 */
class ScorePublishServiceTest extends TestCase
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

    private ScorePublishService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ScorePublishService();
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->semester = $this->semesterNumber(1);
        $this->class = $this->classNamed('12A1');
        $this->math = $this->subject('TOAN');

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->assignment = $this->assign($this->teacher, $this->class, $this->math);

        $this->student = $this->student('HS001', $this->class);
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

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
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

    private function student(string $code, SchoolClass $class): Student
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

    /** Học sinh có cả tài khoản học sinh và tài khoản phụ huynh. */
    private function studentWithAccounts(string $code, ?SchoolClass $class = null): Student
    {
        $studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $studentUser->id,
            'parent_user_id' => $guardianUser->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => ($class ?? $this->class)->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function scoreOf(
        Student $student,
        Subject $subject,
        Semester $semester,
        ScoreType $type = ScoreType::Regular,
        int $seq = 1,
        string $value = '7.00',
        ScoreStatus $status = ScoreStatus::Draft,
    ): Score {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
    }

    private function publishAll(?User $actor = null): int
    {
        return $this->service->publishBatch($actor ?? $this->teacherUser, $this->assignment, $this->semester);
    }

    private function lockSemester(): void
    {
        $this->semester->forceFill(['grades_locked_at' => now()])->save();
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    /** @return array<string, User> */
    private function nonTeacherUsers(): array
    {
        $make = fn (string $state): User => User::factory()->passwordChanged()->{$state}()
            ->create(['school_id' => $this->school->id]);

        return ['student' => $make('student'), 'guardian' => $make('guardian'), 'admin' => $make('admin')];
    }

    // ---------------------------------------------------------------- công bố theo lô

    public function test_cong_bo_chuyen_moi_diem_nhap_cua_phan_cong_thanh_da_cong_bo(): void
    {
        $second = $this->student('HS002', $this->class);
        $this->scoreOf($this->student, $this->math, $this->semester, ScoreType::Regular, 1);
        $this->scoreOf($this->student, $this->math, $this->semester, ScoreType::Midterm, 1, '8.00');
        $this->scoreOf($second, $this->math, $this->semester, ScoreType::Regular, 1, '9.00');

        $this->assertSame(3, $this->publishAll());

        $this->assertSame(3, Score::query()->published()->count());
        $this->assertSame(0, Score::query()->where('status', ScoreStatus::Draft->value)->count());
        $this->assertSame(0, Score::query()->whereNull('published_at')->count());
    }

    public function test_cong_bo_ghi_nhat_ky_published_cho_tung_o_diem(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, value: '8.50');

        $this->publishAll();

        $log = ScoreAuditLog::query()->sole();
        $this->assertSame(ScoreAuditAction::Published->value, $log->action);
        $this->assertSame($score->id, $log->score_id);
        $this->assertSame($this->student->id, $log->student_id);
        $this->assertSame($this->math->id, $log->subject_id);
        $this->assertSame($this->semester->id, $log->semester_id);
        $this->assertSame('draft', $log->old_status);
        $this->assertSame('published', $log->new_status);
        $this->assertSame('8.50', $log->new_value);
        $this->assertSame($this->teacherUser->id, $log->changed_by);
        $this->assertNull($log->reason);
    }

    public function test_cong_bo_khong_dung_den_diem_cua_mon_khac_lop_khac_hoc_ky_khac_hoac_da_cong_bo(): void
    {
        $mine = $this->scoreOf($this->student, $this->math, $this->semester);
        $otherSubject = $this->scoreOf($this->student, $this->subject('VAN'), $this->semester);
        $outsider = $this->student('HS900', $this->classNamed('12A2'));
        $otherClass = $this->scoreOf($outsider, $this->math, $this->semester);
        $otherSemester = $this->scoreOf($this->student, $this->math, $this->semesterNumber(2), value: '9.00');
        $already = $this->scoreOf($this->student, $this->math, $this->semester, ScoreType::Midterm, 1, '6.00', ScoreStatus::Published);

        $this->assertSame(1, $this->publishAll());

        $this->assertSame(ScoreStatus::Published, $mine->fresh()->status);
        $this->assertSame(ScoreStatus::Draft, $otherSubject->fresh()->status);
        $this->assertSame(ScoreStatus::Draft, $otherClass->fresh()->status);
        $this->assertSame(ScoreStatus::Draft, $otherSemester->fresh()->status);
        $this->assertNull($already->fresh()->published_at);
        $this->assertSame(1, ScoreAuditLog::query()->count());
    }

    public function test_khong_co_diem_nhap_thi_tra_ve_0_va_khong_ghi_nhat_ky(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->assertSame(0, $this->publishAll());

        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_giao_vien_khac_khong_cong_bo_duoc(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $this->scoreOf($this->student, $this->math, $this->semester);

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->publishAll($otherUser),
            'Giao vien khong duoc phan cong khong duoc cong bo',
        );

        $this->assertSame(0, Score::query()->published()->count());
        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_hoc_ky_da_khoa_thi_khong_cong_bo_duoc(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester);
        $this->lockSemester();

        $this->assertRaises(AuthorizationException::class, fn () => $this->publishAll(), 'Hoc ky da khoa khong duoc cong bo');

        $this->assertSame(0, Score::query()->published()->count());
        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_cong_bo_duoc(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester);

        foreach ($this->nonTeacherUsers() as $role => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->publishAll($user),
                "Vai tro {$role} khong duoc cong bo",
            );
        }

        $this->assertSame(0, Score::query()->published()->count());
    }

    // ---------------------------------------------------------------- thu hồi công bố

    public function test_thu_hoi_dua_diem_ve_nhap_va_ghi_nhat_ky_kem_ly_do(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, value: '8.00', status: ScoreStatus::Published);

        $result = $this->service->unpublish($this->teacherUser, $score, 'Nhap nham diem');

        $this->assertSame(ScoreStatus::Draft, $result->status);
        $this->assertSame(ScoreStatus::Draft, $score->fresh()->status);
        $this->assertNull($score->fresh()->published_at);

        $log = ScoreAuditLog::query()->sole();
        $this->assertSame(ScoreAuditAction::Unpublished->value, $log->action);
        $this->assertSame($score->id, $log->score_id);
        $this->assertSame('published', $log->old_status);
        $this->assertSame('draft', $log->new_status);
        $this->assertSame('8.00', $log->old_value);
        $this->assertSame($this->teacherUser->id, $log->changed_by);
        $this->assertSame('Nhap nham diem', $log->reason);
    }

    public function test_ly_do_duoc_cat_khoang_trang_hai_dau(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->service->unpublish($this->teacherUser, $score, "  Nhap nham diem  \n");

        $this->assertSame('Nhap nham diem', ScoreAuditLog::query()->sole()->reason);
    }

    public function test_thieu_hoac_sai_do_dai_ly_do_thi_khong_thu_hoi(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        foreach (['', 'abc', '   ab   ', str_repeat('a', 256)] as $bad) {
            $this->assertRaises(
                ValidationException::class,
                fn () => $this->service->unpublish($this->teacherUser, $score, $bad),
                'Ly do khong hop le phai bi tu choi',
            );
        }

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_diem_nhap_thi_khong_thu_hoi_duoc(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester);

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->unpublish($this->teacherUser, $score, 'Nhap nham diem'),
            'Diem nhap khong co gi de thu hoi',
        );

        $this->assertSame(0, ScoreAuditLog::query()->count());
    }

    public function test_giao_vien_khac_khong_thu_hoi_duoc(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->unpublish($otherUser, $score, 'Nhap nham diem'),
            'Giao vien khong duoc phan cong khong duoc thu hoi',
        );

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    public function test_hoc_ky_da_khoa_thi_khong_thu_hoi_duoc(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);
        $this->lockSemester();

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->unpublish($this->teacherUser, $score, 'Nhap nham diem'),
            'Hoc ky da khoa khong duoc thu hoi',
        );

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_thu_hoi_duoc(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        foreach ($this->nonTeacherUsers() as $role => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->unpublish($user, $score, 'Nhap nham diem'),
                "Vai tro {$role} khong duoc thu hoi",
            );
        }

        $this->assertSame(ScoreStatus::Published, $score->fresh()->status);
    }

    // ---------------------------------------------------------------- trọn quy trình

    public function test_cong_bo_roi_thu_hoi_roi_sua_roi_cong_bo_lai(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, value: '6.00');

        $this->assertSame(1, $this->publishAll());
        $this->service->unpublish($this->teacherUser, $score, 'Nhap nham diem');
        (new ScoreEntryService())->save(
            $this->teacherUser,
            $this->student,
            $this->math,
            $this->semester,
            ScoreType::Regular,
            1,
            '9',
        );
        $this->assertSame(1, $this->publishAll());

        $score->refresh();
        $this->assertSame('9.00', $score->value);
        $this->assertSame(ScoreStatus::Published, $score->status);
        $this->assertSame(
            ['published', 'unpublished', 'updated', 'published'],
            ScoreAuditLog::query()->orderBy('id')->pluck('action')->all(),
        );
    }

    // ---------------------------------------------------------------- thông báo khi công bố

    public function test_cong_bo_tao_mot_thong_bao_cho_hoc_sinh_va_phu_huynh(): void
    {
        $student = $this->studentWithAccounts('HS010');
        $this->scoreOf($student, $this->math, $this->semester);

        $this->publishAll();

        $announcement = Announcement::query()->sole();
        $this->assertSame(AnnouncementType::GradesPublished, $announcement->type);
        $this->assertSame($this->class->id, $announcement->class_id);
        $this->assertSame($this->teacherUser->id, $announcement->created_by);
        $this->assertSame($this->school->id, $announcement->school_id);
        $this->assertSame('Điểm mới: Mon TOAN', $announcement->title);
        $this->assertSame('Lớp 12A1 có điểm mới môn Mon TOAN học kỳ 1.', $announcement->body);

        $this->assertEquals(
            collect([$student->user_id, $student->parent_user_id])->sort()->values()->all(),
            AnnouncementRecipient::query()->pluck('user_id')->sort()->values()->all(),
        );
    }

    public function test_nhieu_diem_cua_cung_hoc_sinh_chi_tao_mot_thong_bao(): void
    {
        $student = $this->studentWithAccounts('HS010');
        $this->scoreOf($student, $this->math, $this->semester, ScoreType::Regular, 1);
        $this->scoreOf($student, $this->math, $this->semester, ScoreType::Regular, 2);
        $this->scoreOf($student, $this->math, $this->semester, ScoreType::Midterm, 1, '8.00');

        $this->assertSame(3, $this->publishAll());

        $this->assertSame(1, Announcement::query()->count());
        $this->assertSame(2, AnnouncementRecipient::query()->count());
    }

    public function test_chi_gui_cho_hoc_sinh_co_diem_vua_cong_bo(): void
    {
        $withDraft = $this->studentWithAccounts('HS010');
        $withPublishedOnly = $this->studentWithAccounts('HS011');
        $this->scoreOf($withDraft, $this->math, $this->semester);
        $this->scoreOf($withPublishedOnly, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->publishAll();

        $recipients = AnnouncementRecipient::query()->pluck('user_id')->all();

        $this->assertEqualsCanonicalizing([$withDraft->user_id, $withDraft->parent_user_id], $recipients);
    }

    public function test_hoc_sinh_chua_co_tai_khoan_thi_khong_tao_thong_bao(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester);

        $this->assertSame(1, $this->publishAll());

        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, AnnouncementRecipient::query()->count());
    }

    public function test_khong_co_diem_nhap_thi_khong_tao_thong_bao(): void
    {
        $student = $this->studentWithAccounts('HS010');
        $this->scoreOf($student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->assertSame(0, $this->publishAll());

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_thu_hoi_bao_cho_hoc_sinh_va_phu_huynh(): void
    {
        $student = $this->studentWithAccounts('HS010');
        $score = $this->scoreOf($student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->service->unpublish($this->teacherUser, $score, 'Nhap nham diem');

        $note = Announcement::query()->sole();
        $this->assertStringStartsWith('Thu hồi điểm', $note->title);
        $this->assertStringNotContainsString('Nhap nham', $note->body);
        $this->assertEqualsCanonicalizing(
            [$student->user_id, $student->parent_user_id],
            $note->recipients()->pluck('user_id')->all(),
        );
    }

    public function test_khong_co_quyen_cong_bo_thi_khong_tao_thong_bao(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $student = $this->studentWithAccounts('HS010');
        $this->scoreOf($student, $this->math, $this->semester);

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->publishAll($otherUser),
            'Giao vien khong duoc phan cong khong duoc cong bo',
        );

        $this->assertSame(0, Announcement::query()->count());
    }
}