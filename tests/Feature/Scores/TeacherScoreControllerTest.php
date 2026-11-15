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
use App\Services\Grading\GradeCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang nhập điểm của giáo viên qua HTTP thật: route, EnsureRole, can:view,assignment,
 * ScorePolicy (trong ScoreEntryService), controller và view.
 * Việc giáo viên đúng mở được còn giáo viên khác bị 403 cũng chứng minh
 * can:view,assignment tự tìm đúng TeachingAssignmentPolicy.
 */
class TeacherScoreControllerTest extends TestCase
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

    /** Môn học có số tiết ở khối 12 và khối 11. */
    private function subject(string $code, SubjectType $type = SubjectType::Scored): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => $type,
        ]);

        foreach ([11, 12] as $grade) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => self::PERIODS]);
        }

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

    /** @return array<string, User> tài khoản không phải giáo viên, đã đổi mật khẩu */
    private function nonTeacherUsers(): array
    {
        $make = fn (string $state): User => User::factory()->passwordChanged()->{$state}()
            ->create(['school_id' => $this->school->id]);

        return ['student' => $make('student'), 'guardian' => $make('guardian'), 'admin' => $make('admin')];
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

    private function storeUrl(?TeachingAssignment $assignment = null): string
    {
        return route('teacher.scores.store', $assignment ?? $this->assignment);
    }

    private function showUrlAfterSave(?Semester $semester = null): string
    {
        return route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => ($semester ?? $this->semester)->id]);
    }

    // ---------------------------------------------------------------- trang danh sách

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('teacher.scores.index'))->assertRedirect(route('login'));
    }

    public function test_tai_khoan_chua_doi_mat_khau_bi_chuyen_sang_trang_doi_mat_khau(): void
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);

        $this->actingAs($user)->get(route('teacher.scores.index'))->assertRedirect(route('password.change'));
    }

    public function test_giao_vien_chi_thay_phan_cong_cua_minh_trong_nam_hoc_hien_tai(): void
    {
        // Phân công của giáo viên khác (cùng năm học hiện tại).
        [, $otherTeacher] = $this->teacher('GV002');
        $this->assign($otherTeacher, $this->classNamed('12A2', $this->year), $this->math);

        // Phân công của chính giáo viên này nhưng ở năm học cũ.
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $this->assign($this->teacher, $this->classNamed('11A1', $oldYear, 11), $this->math);

        $response = $this->actingAs($this->teacherUser)->get(route('teacher.scores.index'));

        $response->assertOk()->assertViewIs('teacher.scores.index');
        $response->assertViewHas('assignments', fn ($assignments): bool => $assignments->count() === 1
            && $assignments->first()->is($this->assignment));
    }

    public function test_vai_tro_khac_giao_vien_bi_403_o_trang_danh_sach(): void
    {
        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)->get(route('teacher.scores.index'))->assertForbidden();
        }
    }

    public function test_tai_khoan_giao_vien_khong_co_ho_so_giao_vien_bi_403(): void
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->actingAs($user)->get(route('teacher.scores.index'))->assertForbidden();
    }

    // ---------------------------------------------------------------- trang bảng điểm

    public function test_giao_vien_duoc_phan_cong_mo_duoc_bang_diem(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('teacher.scores.show', $this->assignment));

        $response->assertOk()->assertViewIs('teacher.scores.sheet');
        $sheet = $response->viewData('sheet');
        $this->assertTrue($sheet->assignment->is($this->assignment));
        $this->assertSame([$this->student->id], $sheet->students->modelKeys());
    }

    public function test_bang_diem_hien_diem_da_co_voi_dau_phay(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester, value: '8.50');

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', $this->assignment))
            ->assertOk()
            ->assertSee('8,5', false);
    }

    public function test_chon_hoc_ky_bang_tham_so_semester(): void
    {
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31');

        $response = $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $second->id]));

        $response->assertOk();
        $this->assertSame($second->id, $response->viewData('sheet')->semester->id);
    }

    public function test_hoc_ky_ngoai_danh_sach_duoc_bo_qua_va_dung_hoc_ky_mac_dinh(): void
    {
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $foreign = $this->semesterOf($oldYear, 1, '2025-09-05', '2026-01-15');

        $response = $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $foreign->id]));

        $response->assertOk();
        $this->assertSame($this->semester->id, $response->viewData('sheet')->semester->id);
    }

    public function test_truong_chua_co_hoc_ky_thi_bang_diem_tra_404(): void
    {
        Semester::query()->delete();

        $this->actingAs($this->teacherUser)->get(route('teacher.scores.show', $this->assignment))->assertNotFound();
    }

    public function test_giao_vien_khac_khong_mo_duoc_bang_diem(): void
    {
        [$otherUser] = $this->teacher('GV002');

        $this->actingAs($otherUser)->get(route('teacher.scores.show', $this->assignment))->assertForbidden();
    }

    public function test_vai_tro_khac_giao_vien_bi_403_o_bang_diem(): void
    {
        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)->get(route('teacher.scores.show', $this->assignment))->assertForbidden();
        }
    }

    public function test_phan_cong_cua_nam_hoc_cu_khong_mo_duoc(): void
    {
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $old = $this->assign($this->teacher, $this->classNamed('11A1', $oldYear, 11), $this->math);

        $this->actingAs($this->teacherUser)->get(route('teacher.scores.show', $old))->assertForbidden();
    }

    // ---------------------------------------------------------------- lưu điểm

    public function test_luu_diem_moi_chap_nhan_dau_phay(): void
    {
        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['value' => '8,5']))
            ->assertRedirect($this->showUrlAfterSave())
            ->assertSessionHas('status', 'Đã lưu điểm.');

        $score = Score::query()->sole();
        $this->assertSame('8.50', $score->value);
        $this->assertSame(ScoreStatus::Draft, $score->status);
        $this->assertSame($this->student->id, $score->student_id);
        $this->assertSame($this->teacherUser->id, $score->entered_by);
    }

    public function test_luu_lai_o_da_co_thi_sua_gia_tri_khong_tao_them_o(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester, value: '6.00');

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['value' => '9']))
            ->assertRedirect($this->showUrlAfterSave());

        $this->assertSame(1, Score::query()->count());
        $this->assertSame('9.00', Score::query()->sole()->value);
    }

    public function test_giao_vien_khac_khong_luu_duoc_vao_phan_cong_khong_phai_cua_minh(): void
    {
        [$otherUser] = $this->teacher('GV002');

        $this->actingAs($otherUser)->post($this->storeUrl(), $this->payload())->assertForbidden();

        $this->assertSame(0, Score::query()->count());
    }

    public function test_vai_tro_khac_giao_vien_khong_luu_duoc_diem(): void
    {
        foreach ($this->nonTeacherUsers() as $user) {
            $this->actingAs($user)->post($this->storeUrl(), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Score::query()->count());
    }

    public function test_diem_sai_khuon_dang_bi_tu_choi_va_khong_luu(): void
    {
        foreach (['11', '-1', '7,55', 'abc', ''] as $bad) {
            $this->actingAs($this->teacherUser)
                ->post($this->storeUrl(), $this->payload(['value' => $bad]))
                ->assertSessionHasErrors('value');
        }

        $this->assertSame(0, Score::query()->count());
    }

    public function test_subject_id_khong_khop_phan_cong_thi_404(): void
    {
        $other = $this->subject('VAN');

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['subject_id' => $other->id]))
            ->assertNotFound();

        $this->assertSame(0, Score::query()->count());
    }

    public function test_hoc_sinh_ngoai_lop_thi_404(): void
    {
        $outsider = $this->student('HS900', $this->classNamed('12A2', $this->year), $this->year);

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['student_id' => $outsider->id]))
            ->assertNotFound();

        $this->assertSame(0, Score::query()->count());
    }

    public function test_hoc_ky_ngoai_danh_sach_thi_404_khi_luu(): void
    {
        $oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $foreign = $this->semesterOf($oldYear, 1, '2025-09-05', '2026-01-15');

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['semester_id' => $foreign->id]))
            ->assertNotFound();

        $this->assertSame(0, Score::query()->count());
    }

    public function test_hoc_ky_da_khoa_thi_khong_luu_duoc(): void
    {
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->actingAs($this->teacherUser)->post($this->storeUrl(), $this->payload())->assertForbidden();

        $this->assertSame(0, Score::query()->count());
    }

    public function test_diem_da_cong_bo_thi_khong_sua_duoc(): void
    {
        $this->scoreOf($this->student, $this->math, $this->semester, value: '6.00', status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['value' => '9']))
            ->assertForbidden();

        $this->assertSame('6.00', Score::query()->sole()->value);
    }

    public function test_cot_thuong_xuyen_vuot_so_cot_cua_mon_bi_tu_choi(): void
    {
        $tooMany = GradeCalculator::fromConfig()->regularCount(self::PERIODS) + 1;

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), $this->payload(['seq' => $tooMany]))
            ->assertSessionHasErrors('seq');

        $this->assertSame(0, Score::query()->count());
    }

    public function test_mon_nhan_xet_khong_nhap_duoc_diem_so(): void
    {
        $commented = $this->subject('GDTC', SubjectType::Commented);
        $assignment = $this->assign($this->teacher, $this->class, $commented);

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl($assignment), $this->payload(['subject_id' => $commented->id]))
            ->assertSessionHasErrors('subject_id');

        $this->assertSame(0, Score::query()->count());
    }

    // ---------------------------------------------------------------- xóa điểm

    public function test_xoa_diem_nhap_thi_mat_diem_va_con_nhat_ky(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester);

        $this->actingAs($this->teacherUser)
            ->delete(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertRedirect($this->showUrlAfterSave())
            ->assertSessionHas('status', 'Đã xóa điểm nháp.');

        $this->assertSame(0, Score::query()->count());
        $this->assertDatabaseHas('score_audit_logs', [
            'student_id' => $this->student->id,
            'action' => 'deleted',
            'changed_by' => $this->teacherUser->id,
        ]);
    }

    public function test_diem_da_cong_bo_thi_khong_xoa_duoc(): void
    {
        $score = $this->scoreOf($this->student, $this->math, $this->semester, status: ScoreStatus::Published);

        $this->actingAs($this->teacherUser)
            ->delete(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertForbidden();

        $this->assertSame(1, Score::query()->count());
    }

    public function test_diem_cua_mon_khac_thi_xoa_tra_404(): void
    {
        $score = $this->scoreOf($this->student, $this->subject('VAN'), $this->semester);

        $this->actingAs($this->teacherUser)
            ->delete(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertNotFound();

        $this->assertSame(1, Score::query()->count());
    }

    public function test_diem_cua_hoc_sinh_ngoai_lop_thi_xoa_tra_404(): void
    {
        $outsider = $this->student('HS900', $this->classNamed('12A2', $this->year), $this->year);
        $score = $this->scoreOf($outsider, $this->math, $this->semester);

        $this->actingAs($this->teacherUser)
            ->delete(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertNotFound();

        $this->assertSame(1, Score::query()->count());
    }

    public function test_giao_vien_khac_khong_xoa_duoc_diem(): void
    {
        [$otherUser] = $this->teacher('GV002');
        $score = $this->scoreOf($this->student, $this->math, $this->semester);

        $this->actingAs($otherUser)
            ->delete(route('teacher.scores.destroy', [$this->assignment, $score]))
            ->assertForbidden();

        $this->assertSame(1, Score::query()->count());
    }
}
