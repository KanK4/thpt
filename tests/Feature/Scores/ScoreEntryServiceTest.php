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
use App\Models\ScoreAuditLog;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Grading\GradeCalculator;
use App\Services\Scores\ScoreEntryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ScoreEntryServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private Student $student;

    private Subject $math;

    private Teacher $teacher;

    private ScoreEntryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ScoreEntryService::class);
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
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);

        $this->teacher = $this->teacher('GV001');
        $this->assign($this->teacher, $this->math);
    }

    private function subject(string $code, SubjectType $type = SubjectType::Scored): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => $type,
        ]);
    }

    private function teacher(string $code): Teacher
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        return Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);
    }

    private function assign(Teacher $teacher, Subject $subject): void
    {
        TeachingAssignment::create([
            'school_id' => $this->school->id,
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
        ]);
    }

    private function save(User $actor, ScoreType $type = ScoreType::Regular, int $seq = 1, string $value = '8', ?Subject $subject = null): Score
    {
        return $this->service->save($actor, $this->student, $subject ?? $this->math, $this->semester, $type, $seq, $value);
    }

    public function test_giao_vien_tao_diem_moi_la_diem_nhap_va_ghi_log(): void
    {
        $score = $this->save($this->teacher->user);

        $this->assertSame('8.00', $score->value);
        $this->assertSame(ScoreStatus::Draft, $score->status);
        $this->assertSame($this->teacher->user_id, $score->entered_by);

        $log = ScoreAuditLog::sole();
        $this->assertSame('created', $log->action);
        $this->assertSame($score->id, $log->score_id);
        $this->assertSame('8.00', $log->new_value);
        $this->assertNull($log->old_value);
        $this->assertSame('draft', $log->new_status);
        $this->assertSame($this->teacher->user_id, $log->changed_by);
    }

    public function test_sua_diem_ghi_gia_tri_cu_va_moi(): void
    {
        $this->save($this->teacher->user, value: '8');
        $score = $this->save($this->teacher->user, value: '9.5');

        $this->assertSame('9.50', $score->fresh()->value);
        $this->assertSame(1, Score::count());

        $log = ScoreAuditLog::where('action', 'updated')->sole();
        $this->assertSame('8.00', $log->old_value);
        $this->assertSame('9.50', $log->new_value);
    }

    public function test_luu_lai_cung_gia_tri_khong_ghi_them_log(): void
    {
        $this->save($this->teacher->user, value: '8');
        $this->save($this->teacher->user, value: '8.0');

        $this->assertSame(1, ScoreAuditLog::count());
    }

    public function test_giao_vien_khong_duoc_phan_cong_khong_nhap_duoc_diem(): void
    {
        $other = $this->teacher('GV002');

        try {
            $this->save($other->user);
            $this->fail('Phai bi tu choi');
        } catch (AuthorizationException) {
            $this->assertSame(0, Score::count());
            $this->assertSame(0, ScoreAuditLog::count());
        }
    }

    public function test_cot_tx_vuot_so_cot_toi_da_bi_tu_choi(): void
    {
        $max = GradeCalculator::fromConfig()->regularCount(self::PERIODS);

        $this->save($this->teacher->user, ScoreType::Regular, $max);

        $this->expectException(ValidationException::class);
        $this->save($this->teacher->user, ScoreType::Regular, $max + 1);
    }

    public function test_cot_tx_so_khong_bi_tu_choi(): void
    {
        $this->expectException(ValidationException::class);
        $this->save($this->teacher->user, ScoreType::Regular, 0);
    }

    public function test_diem_giua_ky_chi_co_mot_cot(): void
    {
        $this->save($this->teacher->user, ScoreType::Midterm, 1);

        $this->expectException(ValidationException::class);
        $this->save($this->teacher->user, ScoreType::Midterm, 2);
    }

    public function test_mon_nhan_xet_khong_nhap_diem_so(): void
    {
        $comment = $this->subject('GDQP', SubjectType::Commented);
        $this->assign($this->teacher, $comment);

        $this->expectException(ValidationException::class);
        $this->save($this->teacher->user, ScoreType::Midterm, 1, '8', $comment);
    }

    public function test_mon_khong_co_o_khoi_cua_hoc_sinh_bi_tu_choi_khi_nhap_tx(): void
    {
        $noLevel = $this->subject('SU');
        $this->assign($this->teacher, $noLevel);

        $this->expectException(ValidationException::class);
        $this->save($this->teacher->user, ScoreType::Regular, 1, '8', $noLevel);
    }

    public function test_xoa_diem_nhap_giu_lai_log_voi_score_id_rong(): void
    {
        $score = $this->save($this->teacher->user);

        $this->service->delete($this->teacher->user, $score);

        $this->assertSame(0, Score::count());

        $log = ScoreAuditLog::where('action', 'deleted')->sole();
        $this->assertNull($log->score_id);
        $this->assertSame('8.00', $log->old_value);
        $this->assertSame('draft', $log->old_status);
    }

    public function test_khong_xoa_duoc_diem_da_cong_bo(): void
    {
        $score = $this->save($this->teacher->user);
        $score->forceFill(['status' => ScoreStatus::Published, 'published_at' => now()])->save();

        try {
            $this->service->delete($this->teacher->user, $score->fresh());
            $this->fail('Phai bi tu choi');
        } catch (AuthorizationException) {
            $this->assertSame(1, Score::count());
            $this->assertSame(0, ScoreAuditLog::where('action', 'deleted')->count());
        }
    }
}