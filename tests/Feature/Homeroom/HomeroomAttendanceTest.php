<?php

namespace Tests\Feature\Homeroom;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Trang điểm danh và thẻ chuyên cần qua HTTP. Hôm nay là thứ Sáu 18/12/2026; lớp có tiết thứ Hai, thứ Tư, thứ Sáu.
 */
class HomeroomAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private SchoolClass $class;

    private User $teacherUser;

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
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);

        $period = Period::create(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'M1', 'name' => 'Mon M1', 'type' => SubjectType::Scored,
        ]);

        foreach ([1, 3, 5] as $dayOfWeek) {
            TimetableEntry::create([
                'school_id' => $this->school->id, 'semester_id' => $semester->id, 'class_id' => $this->class->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => $dayOfWeek,
            ]);
        }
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

    private function student(string $code): Student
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

    private function url(?string $date = null): string
    {
        return route('teacher.homeroom.attendance', array_filter(['schoolClass' => $this->class, 'date' => $date]));
    }

    private function storeUrl(): string
    {
        return route('teacher.homeroom.attendance.store', $this->class);
    }

    public function test_giao_vien_chu_nhiem_mo_trang_diem_danh_hom_nay(): void
    {
        $this->student('HS001');
        $this->student('HS002');

        $this->actingAs($this->teacherUser)
            ->get($this->url())
            ->assertOk()
            ->assertViewIs('teacher.homeroom.attendance')
            ->assertSee('Điểm danh lớp 12A1')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Hoc sinh HS002')
            ->assertSee('Chưa điểm danh')
            ->assertSee('Lưu điểm danh')
            ->assertSee('value="2026-12-18"', false);
    }

    public function test_luu_diem_danh_chi_ghi_em_vang_hoac_muon_va_quay_lai_trang(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $this->actingAs($this->teacherUser)
            ->post($this->storeUrl(), [
                'date' => '2026-12-18',
                'entries' => [
                    $a->id => ['status' => 'unexcused', 'note' => 'Om'],
                    $b->id => ['status' => 'late', 'note' => ''],
                ],
            ])
            ->assertRedirect(route('teacher.homeroom.attendance', ['schoolClass' => $this->class, 'date' => '2026-12-18']))
            ->assertSessionHas('status', 'Đã lưu điểm danh ngày 18/12/2026: 2 em vắng hoặc đi muộn.');

        $this->assertSame(2, Attendance::query()->count());
        $this->assertSame(1, DB::table('attendance_days')->where('class_id', $this->class->id)->count());

        $this->get($this->url('2026-12-18'))
            ->assertOk()
            ->assertSee('Đã điểm danh')
            ->assertSee('Vắng không phép');
    }

    public function test_ngay_khong_co_tiet_thi_bao_va_khong_co_nut_luu(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get($this->url('2026-12-15'))
            ->assertOk()
            ->assertSee('Không có tiết học')
            ->assertDontSee('Lưu điểm danh');

        $this->post($this->storeUrl(), ['date' => '2026-12-15', 'entries' => []])->assertSessionHasErrors('date');
        $this->assertSame(0, DB::table('attendance_days')->count());
    }

    public function test_ngay_qua_han_chi_xem_va_khong_luu_duoc(): void
    {
        $a = $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get($this->url('2026-12-04'))
            ->assertOk()
            ->assertSee('Ngày này chưa được điểm danh')
            ->assertDontSee('Lưu điểm danh');

        $this->post($this->storeUrl(), ['date' => '2026-12-04', 'entries' => [$a->id => ['status' => 'late']]])
            ->assertSessionHasErrors('date');
        $this->assertSame(0, Attendance::query()->count());
    }

    public function test_ngay_tuong_lai_khong_diem_danh_truoc_duoc(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get($this->url('2026-12-21'))
            ->assertOk()
            ->assertSee('Chưa tới ngày này')
            ->assertDontSee('Lưu điểm danh');

        $this->post($this->storeUrl(), ['date' => '2026-12-21', 'entries' => []])->assertSessionHasErrors('date');
    }

    public function test_ngay_sai_dinh_dang_quay_ve_hom_nay_va_thieu_ngay_bi_tu_choi(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get($this->url('2026-02-31'))
            ->assertOk()
            ->assertSee('value="2026-12-18"', false);

        $this->post($this->storeUrl(), ['entries' => []])->assertSessionHasErrors('date');
        $this->post($this->storeUrl(), ['date' => 'abc', 'entries' => []])->assertSessionHasErrors('date');
    }

    public function test_trang_dashboard_hien_the_chuyen_can_hom_nay(): void
    {
        $a = $this->student('HS001');
        $this->student('HS002');
        $showUrl = route('teacher.homeroom.show', $this->class);

        $this->actingAs($this->teacherUser)
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Chuyên cần hôm nay')
            ->assertSee('Chưa điểm danh hôm nay.')
            ->assertSee('href="'.route('teacher.homeroom.attendance', $this->class).'"', false);

        $this->post($this->storeUrl(), ['date' => '2026-12-18', 'entries' => [$a->id => ['status' => 'excused', 'note' => 'Di kham']]]);

        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Đi học')
            ->assertSee('1/2')
            ->assertSee('(50%)')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Vắng có phép')
            ->assertSee('Di kham');
    }

    public function test_giao_vien_khac_va_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');
        $payload = ['date' => '2026-12-18', 'entries' => [$a->id => ['status' => 'late']]];

        $this->actingAs($other)->get($this->url())->assertForbidden();
        $this->actingAs($other)->post($this->storeUrl(), $payload)->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->url())->assertForbidden();
            $this->actingAs($user)->post($this->storeUrl(), $payload)->assertForbidden();
        }

        $this->assertSame(0, Attendance::query()->count());

        $this->app['auth']->forgetGuards();
        $this->get($this->url())->assertRedirect(route('login'));
        $this->post($this->storeUrl(), $payload)->assertRedirect(route('login'));
    }
}
