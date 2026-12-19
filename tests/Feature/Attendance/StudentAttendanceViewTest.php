<?php

namespace Tests\Feature\Attendance;

use App\Enums\ConductLevel;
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
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Học sinh và phụ huynh xem chuyên cần và nhận xét GVCN ở trang Tổng quan. Hôm nay là thứ Sáu 18/12/2026. */
class StudentAttendanceViewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private User $studentUser;

    private User $guardianUser;

    private User $teacherUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id, 'user_id' => $this->studentUser->id, 'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001', 'full_name' => 'Hoc sinh HS001', 'date_of_birth' => '2009-01-01',
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A1', 'grade_level' => 12,
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function daily(string $date, string $status, ?string $note = null): void
    {
        Attendance::create([
            'school_id' => $this->school->id, 'class_id' => $this->class->id, 'student_id' => $this->student->id,
            'attendance_date' => $date, 'status' => $status, 'note' => $note, 'recorded_by' => $this->teacherUser->id,
        ]);
    }

    private function page(User $user)
    {
        return $this->actingAs($user)->get(route('student.dashboard', ['student' => $this->student]));
    }

    public function test_chua_co_buoi_nghi_nao_thi_bao_nhe_nhang(): void
    {
        $this->page($this->studentUser)
            ->assertOk()
            ->assertSee('Chuyên cần')
            ->assertSee('chưa ghi nhận buổi nghỉ hoặc đi muộn nào');
    }

    public function test_hoc_sinh_va_phu_huynh_thay_so_buoi_so_tiet_va_lan_gan_day(): void
    {
        $this->daily('2026-12-16', 'excused', 'Di kham 444');
        $this->daily('2026-12-18', 'unexcused');
        $this->daily('2026-12-11', 'late');

        $subject = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Mon TOAN', 'type' => SubjectType::Scored]);
        $period = Period::create(['school_id' => $this->school->id, 'number' => 2, 'start_time' => '07:50', 'end_time' => '08:35']);
        PeriodAttendance::create([
            'school_id' => $this->school->id, 'class_id' => $this->class->id, 'subject_id' => $subject->id, 'period_id' => $period->id,
            'student_id' => $this->student->id, 'attendance_date' => '2026-12-17', 'status' => 'late', 'recorded_by' => $this->teacherUser->id,
        ]);

        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->page($user)
                ->assertOk()
                ->assertSee('Vắng cả ngày: 2 buổi (có phép 1, không phép 1)')
                ->assertSee('đi muộn 1 lần')
                ->assertSee('Vắng theo tiết: 0 tiết')
                ->assertSee('Tiết 2 · Mon TOAN')
                ->assertSee('Vắng không phép')
                ->assertSee('Di kham 444');
        }
    }

    public function test_diem_danh_ngoai_hoc_ky_khong_duoc_tinh(): void
    {
        $this->daily('2026-06-01', 'unexcused', 'Ngoai ky 555');

        $this->page($this->studentUser)
            ->assertOk()
            ->assertDontSee('Ngoai ky 555')
            ->assertSee('chưa ghi nhận buổi nghỉ hoặc đi muộn nào');
    }

    public function test_nhan_xet_gvcn_chi_hien_khi_da_chot_ren_luyen(): void
    {
        HomeroomComment::create([
            'school_id' => $this->school->id, 'student_id' => $this->student->id, 'semester_id' => $this->semester->id,
            'content' => 'Nhan xet kin 333', 'written_by' => $this->teacherUser->id,
        ]);

        $this->page($this->studentUser)->assertOk()->assertDontSee('Nhan xet kin 333')->assertSee('Chưa có nhận xét được công bố.');

        $rating = ConductRating::create([
            'school_id' => $this->school->id, 'student_id' => $this->student->id, 'semester_id' => $this->semester->id,
            'level' => ConductLevel::Tot, 'rated_by' => $this->teacherUser->id, 'published_at' => null,
        ]);

        $this->page($this->guardianUser)->assertOk()->assertDontSee('Nhan xet kin 333');

        $rating->forceFill(['published_at' => now()])->save();

        foreach ([$this->studentUser, $this->guardianUser] as $user) {
            $this->page($user)->assertOk()->assertSee('Nhan xet kin 333')->assertSee('Học kỳ 1 · 2026-2027');
        }
    }
}
