<?php

namespace Tests\Feature\Attendance;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\PeriodAttendance;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang điểm danh theo tiết của giáo viên bộ môn. Hôm nay là thứ Sáu 18/12/2026.
 * GV001 dạy Toán lớp 12A1: thứ Hai tiết 1; thứ Sáu tiết 1 và 2.
 */
class TeacherPeriodAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacherUser;

    private TeachingAssignment $assignment;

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
        $semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);
        $math = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => SubjectType::Scored,
        ]);

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $teacher->id,
            'class_id' => $class->id, 'subject_id' => $math->id,
        ]);

        foreach ([[1, 1], [2, 5], [1, 5]] as [$number, $day]) {
            $period = Period::query()->where('school_id', $this->school->id)->where('number', $number)->first()
                ?? Period::create([
                    'school_id' => $this->school->id, 'number' => $number,
                    'start_time' => sprintf('%02d:00', 6 + $number), 'end_time' => sprintf('%02d:45', 6 + $number),
                ]);

            TimetableEntry::create([
                'school_id' => $this->school->id, 'semester_id' => $semester->id, 'class_id' => $class->id,
                'subject_id' => $math->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => $day,
            ]);
        }

        $this->student = Student::create([
            'school_id' => $this->school->id, 'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001', 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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

    private function url(array $query = []): string
    {
        return route('teacher.subject.attendance', ['assignment' => $this->assignment] + $query);
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_giao_vien_duoc_phan_cong_mo_duoc_trang_va_thay_danh_sach_lop(): void
    {
        $this->actingAs($this->teacherUser)
            ->get($this->url(['date' => '2026-12-18']))
            ->assertOk()
            ->assertSee('Điểm danh tiết')
            ->assertSee('Tiết 1')
            ->assertSee('Tiết 2')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Lưu điểm danh');
    }

    public function test_khong_co_ngay_thi_mac_dinh_la_hom_nay(): void
    {
        $this->actingAs($this->teacherUser)->get($this->url())->assertOk()->assertSee('18/12/2026');
    }

    public function test_chon_tiet_la_thi_lay_tiet_dau(): void
    {
        $this->actingAs($this->teacherUser)
            ->get($this->url(['date' => '2026-12-18', 'period' => '99']))
            ->assertOk()
            ->assertSee('Danh sách lớp · tiết 1');
    }

    public function test_ngay_khong_co_tiet_bao_khong_co_tiet_hoc(): void
    {
        $this->actingAs($this->teacherUser)
            ->get($this->url(['date' => '2026-12-17']))
            ->assertOk()
            ->assertSee('Không có tiết học')
            ->assertDontSee('Lưu điểm danh');
    }

    public function test_ngay_chua_toi_khong_cho_diem_danh(): void
    {
        $this->actingAs($this->teacherUser)
            ->get($this->url(['date' => '2026-12-21']))
            ->assertOk()
            ->assertSee('Chưa tới ngày này')
            ->assertDontSee('Lưu điểm danh');
    }

    public function test_giao_vien_khac_bi_403(): void
    {
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($other)
            ->post(route('teacher.subject.attendance.store', $this->assignment), ['date' => '2026-12-18', 'period' => 1])
            ->assertForbidden();
    }

    public function test_luu_diem_danh_ghi_vao_csdl_va_quay_ve_trang(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.subject.attendance.store', $this->assignment), [
                'date' => '2026-12-18',
                'period' => 1,
                'entries' => [$this->student->id => ['status' => 'late', 'note' => 'Xe hong']],
            ])
            ->assertRedirect($this->url(['date' => '2026-12-18', 'period' => 1]))
            ->assertSessionHas('status');

        $mark = PeriodAttendance::query()->sole();

        $this->assertSame($this->student->id, (int) $mark->student_id);
        $this->assertSame('late', $mark->status->value);
        $this->assertSame('Xe hong', $mark->note);

        $this->actingAs($this->teacherUser)
            ->get($this->url(['date' => '2026-12-18', 'period' => 1]))
            ->assertOk()
            ->assertSee('đã điểm danh');
    }

    public function test_tiet_khong_co_trong_lich_bi_tu_choi_khi_luu(): void
    {
        $this->actingAs($this->teacherUser)
            ->from($this->url())
            ->post(route('teacher.subject.attendance.store', $this->assignment), ['date' => '2026-12-17', 'period' => 1])
            ->assertSessionHasErrors('period');

        $this->assertSame(0, PeriodAttendance::query()->count());
    }

    public function test_du_lieu_gui_len_sai_dinh_dang_bi_tu_choi(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('teacher.subject.attendance.store', $this->assignment), ['date' => '18/12/2026', 'period' => 'abc'])
            ->assertSessionHasErrors(['date', 'period']);
    }
}
