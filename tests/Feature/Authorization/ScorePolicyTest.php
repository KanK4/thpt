<?php

namespace Tests\Feature\Authorization;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test trực tiếp ScorePolicy: ai được tạo, sửa, xóa, công bố và thu hồi công bố điểm.
 */
class ScorePolicyTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private Student $student;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $this->class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $year->id,
        ]);

        $this->math = $this->subject('TOAN');
    }

    private function subject(string $code): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
        ]);
    }

    private function teacher(string $code, ?School $school = null): Teacher
    {
        $school ??= $this->school;

        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id]);

        return Teacher::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);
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

    private function score(ScoreStatus $status = ScoreStatus::Draft): Score
    {
        return Score::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'subject_id' => $this->math->id,
            'semester_id' => $this->semester->id,
            'type' => ScoreType::Regular,
            'seq' => 1,
            'value' => '8.00',
            'score_date' => '2026-10-01',
            'status' => $status,
        ]);
    }

    private function canCreate(User $user): bool
    {
        return $user->can('create', [Score::class, $this->student, $this->math->id, $this->semester]);
    }

    private function canPublish(User $user, TeachingAssignment $assignment, ?Semester $semester = null): bool
    {
        return $user->can('publish', [Score::class, $assignment, $semester ?? $this->semester]);
    }

    public function test_giao_vien_duoc_phan_cong_dung_lop_dung_mon_tao_duoc_diem(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);

        $this->assertTrue($this->canCreate($teacher->user));
    }

    public function test_giao_vien_day_mon_khac_o_cung_lop_khong_tao_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->subject('VAN'));

        $this->assertFalse($this->canCreate($teacher->user));
    }

    public function test_giao_vien_day_lop_khac_khong_tao_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $otherClass = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->class->academic_year_id,
            'name' => '12A2',
            'grade_level' => 12,
        ]);
        $this->assign($teacher, $otherClass, $this->math);

        $this->assertFalse($this->canCreate($teacher->user));
    }

    public function test_giao_vien_chu_nhiem_khong_co_phan_cong_khong_tao_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $this->class->forceFill(['homeroom_teacher_id' => $teacher->id])->save();

        $this->assertFalse($this->canCreate($teacher->user));
    }

    public function test_giao_vien_truong_khac_khong_tao_duoc(): void
    {
        $outsider = $this->teacher('GV900', School::factory()->create());
        $this->assign($outsider, $this->class, $this->math);

        $this->assertFalse($this->canCreate($outsider->user));
    }

    public function test_hoc_ky_da_khoa_khong_tao_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->assertFalse($this->canCreate($teacher->user));
    }

    public function test_giao_vien_sua_va_xoa_duoc_diem_nhap(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $score = $this->score(ScoreStatus::Draft);

        $this->assertTrue($teacher->user->can('update', $score));
        $this->assertTrue($teacher->user->can('delete', $score));
    }

    public function test_giao_vien_khong_sua_hoac_xoa_duoc_diem_da_cong_bo(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $score = $this->score(ScoreStatus::Published);

        $this->assertFalse($teacher->user->can('update', $score));
        $this->assertFalse($teacher->user->can('delete', $score));
    }

    public function test_giao_vien_khong_duoc_phan_cong_khong_sua_duoc_diem_nhap(): void
    {
        $other = $this->teacher('GV002');
        $score = $this->score(ScoreStatus::Draft);

        $this->assertFalse($other->user->can('update', $score));
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_tao_duoc_diem(): void
    {
        foreach (['admin', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);

            $this->assertFalse($this->canCreate($user), "Vai tro {$role} khong duoc nhap diem");
        }
    }

    // ---------------------------------------------------------------- công bố theo lô

    public function test_giao_vien_duoc_phan_cong_cong_bo_duoc_theo_lo(): void
    {
        $teacher = $this->teacher('GV001');
        $assignment = $this->assign($teacher, $this->class, $this->math);

        $this->assertTrue($this->canPublish($teacher->user, $assignment));
    }

    public function test_giao_vien_khac_khong_cong_bo_duoc_phan_cong_cua_nguoi_khac(): void
    {
        $assignment = $this->assign($this->teacher('GV001'), $this->class, $this->math);
        $other = $this->teacher('GV002');

        $this->assertFalse($this->canPublish($other->user, $assignment));
    }

    public function test_giao_vien_truong_khac_khong_cong_bo_duoc(): void
    {
        $assignment = $this->assign($this->teacher('GV001'), $this->class, $this->math);
        $outsider = $this->teacher('GV900', School::factory()->create());

        $this->assertFalse($this->canPublish($outsider->user, $assignment));
    }

    public function test_hoc_ky_da_khoa_khong_cong_bo_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $assignment = $this->assign($teacher, $this->class, $this->math);
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->assertFalse($this->canPublish($teacher->user, $assignment));
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_khong_cong_bo_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $assignment = $this->assign($teacher, $this->class, $this->math);

        $oldYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-05',
            'end_date' => '2026-05-31',
            'is_current' => false,
        ]);
        $oldSemester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $oldYear->id,
            'number' => 1,
            'start_date' => '2025-09-05',
            'end_date' => '2026-01-15',
        ]);

        $this->assertFalse($this->canPublish($teacher->user, $assignment, $oldSemester));
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_cong_bo_duoc(): void
    {
        $assignment = $this->assign($this->teacher('GV001'), $this->class, $this->math);

        foreach (['admin', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);

            $this->assertFalse($this->canPublish($user, $assignment), "Vai tro {$role} khong duoc cong bo diem");
        }
    }

    // ---------------------------------------------------------------- thu hồi công bố

    public function test_giao_vien_duoc_phan_cong_thu_hoi_duoc_diem_da_cong_bo(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $score = $this->score(ScoreStatus::Published);

        $this->assertTrue($teacher->user->can('unpublish', $score));
    }

    public function test_diem_nhap_thi_khong_co_gi_de_thu_hoi(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $score = $this->score(ScoreStatus::Draft);

        $this->assertFalse($teacher->user->can('unpublish', $score));
    }

    public function test_giao_vien_khong_duoc_phan_cong_khong_thu_hoi_duoc(): void
    {
        $other = $this->teacher('GV002');
        $score = $this->score(ScoreStatus::Published);

        $this->assertFalse($other->user->can('unpublish', $score));
    }

    public function test_hoc_ky_da_khoa_khong_thu_hoi_duoc(): void
    {
        $teacher = $this->teacher('GV001');
        $this->assign($teacher, $this->class, $this->math);
        $score = $this->score(ScoreStatus::Published);
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->assertFalse($teacher->user->can('unpublish', $score));
    }

    public function test_admin_hoc_sinh_phu_huynh_khong_thu_hoi_duoc(): void
    {
        $score = $this->score(ScoreStatus::Published);

        foreach (['admin', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);

            $this->assertFalse($user->can('unpublish', $score), "Vai tro {$role} khong duoc thu hoi cong bo");
        }
    }
}