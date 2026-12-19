<?php

namespace Tests\Feature\Teaching;

use App\Enums\AttendanceStatus;
use App\Enums\ConductLevel;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\ConductRating;
use App\Models\HomeroomComment;
use App\Models\Period;
use App\Models\PeriodAttendance;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Hồ sơ một học sinh: GVCN xem đủ, giáo viên bộ môn chỉ xem phần môn mình dạy.
 * GV001 chủ nhiệm 12A1; GV002 dạy Toán 12A1; môn Văn không ai trong hai người này dạy.
 */
class TeacherStudentProfileTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $hk1;

    private User $homeUser;

    private User $subjectUser;

    private SchoolClass $class;

    private Subject $math;

    private Subject $lit;

    private TeachingAssignment $mathAssignment;

    private Student $a;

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

        [$this->homeUser, $homeTeacher] = $this->teacher('GV001');
        [$this->subjectUser, $subjectTeacher] = $this->teacher('GV002');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $homeTeacher->id,
        ]);

        $this->math = $this->subject('TOAN', 'Mon Toan Thu');
        $this->lit = $this->subject('VAN', 'Mon Van Thu');

        $this->mathAssignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $subjectTeacher->id,
            'class_id' => $this->class->id, 'subject_id' => $this->math->id,
        ]);

        $this->a = $this->studentIn('HS001');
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

    private function subject(string $code, string $name): Subject
    {
        $subject = Subject::create([
            'school_id' => $this->school->id, 'code' => $code, 'name' => $name,
            'type' => SubjectType::Scored, 'is_elective' => false,
        ]);
        SubjectLevel::forceCreate(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => 35]);

        return $subject;
    }

    private function newStudent(string $code): Student
    {
        return Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
    }

    private function studentIn(string $code): Student
    {
        $student = $this->newStudent($code);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        return $student;
    }

    /** Đủ 2 TX, GK, CK cùng giá trị nên ĐTB môn đúng bằng giá trị đó. */
    private function give(Student $student, Subject $subject, string $value, ScoreStatus $status = ScoreStatus::Published): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            Score::create([
                'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
                'semester_id' => $this->hk1->id, 'type' => $type, 'seq' => $seq, 'value' => $value,
                'score_date' => '2026-10-01', 'status' => $status,
                'published_at' => $status === ScoreStatus::Published ? now() : null,
            ]);
        }
    }

    private function homeUrl(?Student $student = null): string
    {
        return route('teacher.homeroom.student', [
            'schoolClass' => $this->class->id, 'studentId' => ($student ?? $this->a)->id, 'semester' => $this->hk1->id,
        ]);
    }

    private function subjectUrl(?Student $student = null): string
    {
        return route('teacher.subject.student', [
            'assignment' => $this->mathAssignment->id, 'studentId' => ($student ?? $this->a)->id, 'semester' => $this->hk1->id,
        ]);
    }

    public function test_gvcn_xem_ho_so_day_du(): void
    {
        $this->give($this->a, $this->math, '4.00');
        $this->give($this->a, $this->lit, '8.00');

        ConductRating::create([
            'school_id' => $this->school->id, 'student_id' => $this->a->id, 'semester_id' => $this->hk1->id,
            'level' => ConductLevel::Tot, 'note' => 'Ghi chu ren luyen A', 'rated_by' => $this->homeUser->id,
        ]);
        Attendance::create([
            'school_id' => $this->school->id, 'class_id' => $this->class->id, 'student_id' => $this->a->id,
            'attendance_date' => '2026-10-05', 'status' => AttendanceStatus::Unexcused, 'recorded_by' => $this->homeUser->id,
        ]);
        HomeroomComment::create([
            'school_id' => $this->school->id, 'student_id' => $this->a->id, 'semester_id' => $this->hk1->id,
            'content' => 'Nhan xet chung A', 'written_by' => $this->homeUser->id,
        ]);
        SubjectComment::create([
            'school_id' => $this->school->id, 'student_id' => $this->a->id, 'subject_id' => $this->math->id,
            'semester_id' => $this->hk1->id, 'content' => 'Nhan xet Toan A', 'written_by' => $this->subjectUser->id,
        ]);

        $this->actingAs($this->homeUser)
            ->get($this->homeUrl())
            ->assertOk()
            ->assertViewIs('teacher.student.profile')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Mon Toan Thu')
            ->assertSee('Mon Van Thu')
            ->assertSee('Dưới 5,0')
            ->assertSee('Vắng không phép')
            ->assertSee('Ghi chu ren luyen A')
            ->assertSee('Chưa chốt')
            ->assertSee('Nhan xet chung A')
            ->assertSee('Nhan xet Toan A');
    }

    public function test_diem_nhap_chua_cong_bo_khong_hien(): void
    {
        $this->give($this->a, $this->math, '9.00', ScoreStatus::Draft);

        $this->actingAs($this->homeUser)
            ->get($this->homeUrl())
            ->assertOk()
            ->assertSee('Chưa có điểm đã công bố trong học kỳ này.')
            ->assertDontSee('Mon Toan Thu');
    }

    public function test_hoc_sinh_ngoai_lop_bi_404(): void
    {
        $outside = $this->newStudent('HS999');

        $this->actingAs($this->homeUser)->get($this->homeUrl($outside))->assertNotFound();
        $this->actingAs($this->subjectUser)->get($this->subjectUrl($outside))->assertNotFound();
    }

    public function test_quyen_truy_cap_ho_so_gvcn(): void
    {
        [$other] = $this->teacher('GV003');

        $this->actingAs($this->subjectUser)->get($this->homeUrl())->assertForbidden();
        $this->actingAs($other)->get($this->homeUrl())->assertForbidden();

        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->homeUrl())->assertForbidden();
            $this->actingAs($user)->get($this->subjectUrl())->assertForbidden();
        }

        Auth::logout();
        $this->get($this->homeUrl())->assertRedirect(route('login'));
        $this->get($this->subjectUrl())->assertRedirect(route('login'));
    }

    public function test_gvcn_khong_duoc_phan_cong_mon_thi_bi_chan_o_trang_mon(): void
    {
        $this->actingAs($this->homeUser)->get($this->subjectUrl())->assertForbidden();
    }

    public function test_giao_vien_bo_mon_chi_thay_phan_mon_minh_day(): void
    {
        $this->give($this->a, $this->math, '8.00');
        $this->give($this->a, $this->lit, '3.00');

        ConductRating::create([
            'school_id' => $this->school->id, 'student_id' => $this->a->id, 'semester_id' => $this->hk1->id,
            'level' => ConductLevel::Tot, 'note' => 'Ghi chu ren luyen A', 'rated_by' => $this->homeUser->id,
        ]);
        HomeroomComment::create([
            'school_id' => $this->school->id, 'student_id' => $this->a->id, 'semester_id' => $this->hk1->id,
            'content' => 'Nhan xet chung A', 'written_by' => $this->homeUser->id,
        ]);

        // Ràng buộc pa_student_slot_unique = (student_id, attendance_date, period_id): một học sinh chỉ có
        // một bản ghi cho mỗi tiết trong ngày, nên mỗi môn phải nằm ở một tiết khác nhau.
        $periods = [
            1 => Period::create(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']),
            2 => Period::create(['school_id' => $this->school->id, 'number' => 2, 'start_time' => '07:50', 'end_time' => '08:35']),
        ];

        foreach ([[$this->math, 'Ghi chu toan', 1], [$this->lit, 'Ghi chu van', 2]] as [$subject, $note, $periodNumber]) {
            PeriodAttendance::create([
                'school_id' => $this->school->id, 'class_id' => $this->class->id, 'subject_id' => $subject->id,
                'period_id' => $periods[$periodNumber]->id, 'student_id' => $this->a->id, 'attendance_date' => '2026-10-06',
                'status' => AttendanceStatus::Late, 'note' => $note, 'recorded_by' => $this->subjectUser->id,
            ]);
        }

        $this->actingAs($this->subjectUser)
            ->get($this->subjectUrl())
            ->assertOk()
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Mon Toan Thu')
            ->assertSee('8,0')
            ->assertSee('Ghi chu toan')
            ->assertDontSee('Mon Van Thu')
            ->assertDontSee('Ghi chu van')
            ->assertDontSee('Ghi chu ren luyen A')
            ->assertDontSee('Nhan xet chung A')
            ->assertDontSee('Rèn luyện');
    }

    public function test_lien_ket_tu_trang_thong_ke_va_trang_lop_chu_nhiem(): void
    {
        $this->give($this->a, $this->math, '4.00');

        $this->actingAs($this->subjectUser)
            ->get(route('teacher.subject.stats', ['assignment' => $this->mathAssignment->id, 'semester' => $this->hk1->id]))
            ->assertOk()
            ->assertSee(e($this->subjectUrl()), false);

        $this->actingAs($this->homeUser)
            ->get(route('teacher.homeroom.show', ['schoolClass' => $this->class->id, 'semester' => $this->hk1->id]))
            ->assertOk()
            ->assertSee(e($this->homeUrl()), false);
    }
}