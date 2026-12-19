<?php

namespace Tests\Feature\Subject;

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

/** Lịch sử sửa điểm của môn mình dạy (ưu tiên 5b). */
class SubjectScoreHistoryTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private Semester $hk2;

    private User $teacherUser;

    private Teacher $teacher;

    private SchoolClass $class;

    private Subject $math;

    private Subject $physics;

    private TeachingAssignment $assignment;

    private Student $a;

    private Student $b;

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
        $this->physics = $this->subject('LY', 'Mon Ly Thu', SubjectType::Scored);
        $this->assignment = $this->assign($this->math);

        $this->a = $this->student('HS001', true);
        $this->b = $this->student('HS002', true);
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

    private function student(string $code, bool $inClass): Student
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

    private function score(Student $student, ScoreType $type, int $seq, string $value, ?Subject $subject = null): Score
    {
        return Score::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => ($subject ?? $this->math)->id,
            'semester_id' => $this->hk1->id, 'type' => $type, 'seq' => $seq, 'value' => $value,
            'score_date' => '2026-10-01', 'status' => ScoreStatus::Draft,
        ]);
    }

    private function log(
        Student $student,
        ScoreAuditAction $action,
        ?string $old,
        ?string $new,
        ?Score $score = null,
        ?string $reason = null,
        ?Subject $subject = null,
        ?Semester $semester = null,
        string $at = '2026-10-10 08:00:00',
    ): ScoreAuditLog {
        return ScoreAuditLog::forceCreate([
            'score_id' => $score?->id,
            'student_id' => $student->id,
            'subject_id' => ($subject ?? $this->math)->id,
            'semester_id' => ($semester ?? $this->hk1)->id,
            'action' => $action->value,
            'old_value' => $old,
            'new_value' => $new,
            'changed_by' => $this->teacherUser->id,
            'reason' => $reason,
            'created_at' => $at,
        ]);
    }

    private function url(array $extra = [], ?TeachingAssignment $assignment = null): string
    {
        return route('teacher.subject.history', ['assignment' => ($assignment ?? $this->assignment)->id, 'semester' => $this->hk1->id] + $extra);
    }

    public function test_chi_hien_nhat_ky_dung_mon_dung_hoc_ky_va_hoc_sinh_trong_lop(): void
    {
        $outsider = $this->student('HS900', false);

        $this->log($this->a, ScoreAuditAction::Updated, '7.00', '8.00', $this->score($this->a, ScoreType::Regular, 1, '8.00'), 'Nhap nham');
        $this->log($this->b, ScoreAuditAction::Created, null, '6.00', $this->score($this->b, ScoreType::Midterm, 1, '6.00'));
        $this->log($outsider, ScoreAuditAction::Created, null, '9.00', null, 'NGOAI-LOP-BI-MAT');
        $this->log($this->a, ScoreAuditAction::Created, null, '5.00', null, 'LY-BI-MAT', $this->physics);
        $this->log($this->a, ScoreAuditAction::Created, null, '5.00', null, 'HK2-BI-MAT', null, $this->hk2);

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertViewIs('teacher.subject.history')
            ->assertSee('Lịch sử sửa điểm')
            ->assertSee('Mon Toan Thu')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Hoc sinh HS002')
            ->assertSee('Nhap nham')
            ->assertSee('7 → 8')
            ->assertSee('TX1')
            ->assertSee('GK')
            ->assertDontSee('Hoc sinh HS900')
            ->assertDontSee('NGOAI-LOP-BI-MAT')
            ->assertDontSee('LY-BI-MAT')
            ->assertDontSee('HK2-BI-MAT');
    }

    public function test_moi_nhat_xep_truoc_va_hien_nguoi_thuc_hien(): void
    {
        $this->log($this->a, ScoreAuditAction::Created, null, '6.00', null, null, null, null, '2026-10-01 08:00:00');
        $this->log($this->b, ScoreAuditAction::Created, null, '9.00', null, null, null, null, '2026-10-20 09:30:00');

        $response = $this->actingAs($this->teacherUser)->get($this->url())->assertOk()
            ->assertSee('20/10/2026 09:30')
            ->assertSee($this->teacherUser->full_name);

        $rows = $response->viewData('data')['rows'];
        $this->assertSame('HS002', $rows[0]['student_code']);
        $this->assertSame('HS001', $rows[1]['student_code']);
    }

    public function test_loc_theo_hanh_dong_va_bo_qua_hanh_dong_la(): void
    {
        $this->log($this->a, ScoreAuditAction::Updated, '7.00', '8.00');
        $this->log($this->b, ScoreAuditAction::Created, null, '6.00');

        $this->actingAs($this->teacherUser)->get($this->url(['action' => 'updated']))
            ->assertOk()
            ->assertSee('Hoc sinh HS001')
            ->assertDontSee('Hoc sinh HS002')
            ->assertSee('Bỏ lọc');

        $this->get($this->url(['action' => 'khong-co']))
            ->assertOk()
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Hoc sinh HS002');

        $this->get($this->url().'&action[]=updated')->assertOk()->assertSee('Hoc sinh HS002');
    }

    public function test_diem_da_xoa_khong_biet_cot_thi_ghi_diem_da_xoa(): void
    {
        $this->log($this->a, ScoreAuditAction::Deleted, '4.50', null);

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('<td>Điểm đã xóa</td>', false)
            ->assertSee('4,5');
    }

    public function test_cong_bo_va_thu_hoi_hien_mot_gia_tri_va_ly_do(): void
    {
        $this->log($this->a, ScoreAuditAction::Unpublished, '8.00', '8.00', null, 'Sua lai diem');

        $response = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Sua lai diem');

        $row = $response->viewData('data')['rows'][0];
        $this->assertSame('8', $row['change']);
        $this->assertSame('Thu hồi công bố', $row['action']);
    }

    public function test_bo_loc_dem_theo_hanh_dong_khong_phu_thuoc_bo_loc(): void
    {
        $this->log($this->a, ScoreAuditAction::Updated, '7.00', '8.00');
        $this->log($this->b, ScoreAuditAction::Created, null, '6.00');
        $this->log($this->b, ScoreAuditAction::Created, null, '5.00');

        $data = $this->actingAs($this->teacherUser)->get($this->url(['action' => 'created']))->viewData('data');

        $this->assertSame(2, $data['total']);
        $counts = $data['counts'];
        ksort($counts);
        $this->assertSame(['created' => 2, 'updated' => 1], $counts);
    }

    public function test_chua_co_nhat_ky_thi_bao_trong(): void
    {
        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có thay đổi điểm nào trong học kỳ này.');
    }

    public function test_mon_nhan_xet_khong_co_lich_su(): void
    {
        $pe = $this->subject('GDTC', 'Mon The Duc', SubjectType::Commented);
        $assignment = $this->assign($pe);

        $this->actingAs($this->teacherUser)->get($this->url([], $assignment))
            ->assertOk()
            ->assertSee('Môn nhận xét không có điểm số');
    }

    public function test_trang_nhap_diem_co_nut_lich_su(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.subject.history', $this->assignment->id), false)
            ->assertSee('Lịch sử sửa điểm');
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $this->log($this->a, ScoreAuditAction::Created, null, '6.00');
        [$other] = $this->teacher('GV002');
        $url = $this->url();

        $this->actingAs($other)->get($url)->assertForbidden();

        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->get($url)->assertRedirect(route('login'));
    }
}
