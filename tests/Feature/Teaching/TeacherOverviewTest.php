<?php

namespace Tests\Feature\Teaching;

use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang đầu của giáo viên (route home). Hôm nay là thứ Sáu 18/12/2026.
 * GV001 dạy Toán lớp 12A1: thứ Sáu tiết 1 và 2.
 */
class TeacherOverviewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private User $teacherUser;

    private SchoolClass $class;

    private Subject $math;

    private TeachingAssignment $assignment;

    private TimetableEntry $friday1;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien GV001',
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);
        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Mon TOAN', 'type' => SubjectType::Scored,
        ]);
        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $teacher->id,
            'class_id' => $this->class->id, 'subject_id' => $this->math->id,
        ]);

        foreach ([1, 2] as $number) {
            $period = Period::create([
                'school_id' => $this->school->id, 'number' => $number,
                'start_time' => sprintf('%02d:00', 6 + $number), 'end_time' => sprintf('%02d:45', 6 + $number),
            ]);

            $entry = TimetableEntry::create([
                'school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->class->id,
                'subject_id' => $this->math->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => 5,
            ]);

            if ($number === 1) {
                $this->friday1 = $entry;
            }
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function student(string $code, bool $inClass = true): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);

        if ($inClass) {
            ClassStudent::create([
                'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
            ]);
        }

        return $student;
    }

    private function score(Student $student, int $seq, string $status): void
    {
        Score::forceCreate([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $this->math->id,
            'semester_id' => $this->semester->id, 'type' => ScoreType::cases()[0], 'seq' => $seq,
            'value' => '7.50', 'score_date' => '2026-12-10', 'status' => $status,
            'published_at' => $status === 'published' ? now() : null, 'entered_by' => $this->teacherUser->id,
        ]);
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_giao_vien_thay_trang_tom_tat_va_tiet_hom_nay(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('home'));

        $response->assertOk()
            ->assertViewIs('teacher.home')
            ->assertSee('Tiết dạy hôm nay')
            ->assertSee('Mon TOAN')
            ->assertSee('Tiết 1')
            ->assertSee('Tiết 2')
            ->assertSee('Chưa điểm danh')
            ->assertSee('Nhập điểm')
            ->assertSee('js/teacher-home.js')
            ->assertSee('data-home-filter', false);

        $this->assertSame([1, 2], array_column($response->viewData('overview')['lessons'], 'number'));
    }

    public function test_tiet_nghi_hien_chu_tiet_nghi_va_khong_co_nut_diem_danh(): void
    {
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday1->id,
            'change_date' => '2026-12-18', 'type' => 'cancelled',
        ]);

        $link = e(route('teacher.subject.attendance', ['assignment' => $this->assignment, 'date' => '2026-12-18', 'period' => 1]));

        $this->actingAs($this->teacherUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Tiết nghỉ')
            ->assertDontSee($link, false);
    }

    public function test_dem_dung_o_diem_nhap_chua_cong_bo_chi_cua_hoc_sinh_trong_lop(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $outside = $this->student('HS003', false);

        $this->score($a, 1, 'draft');
        $this->score($b, 1, 'draft');
        $this->score($a, 2, 'published');
        $this->score($outside, 1, 'draft');

        $response = $this->actingAs($this->teacherUser)->get(route('home'))->assertOk();

        $overview = $response->viewData('overview');

        $this->assertSame(2, $overview['draft_total']);
        $this->assertSame(2, $overview['rows'][0]['draft_count']);
    }

    public function test_lop_chua_co_diem_cong_bo_thi_khong_co_hoc_sinh_duoi_nam(): void
    {
        $this->student('HS001');

        $overview = $this->actingAs($this->teacherUser)->get(route('home'))->assertOk()->viewData('overview');

        $this->assertSame(0, $overview['rows'][0]['below_count']);
        $this->assertSame(0, $overview['below_classes']);
    }

    public function test_lien_ket_nhap_diem_va_thong_ke_dung_hoc_ky(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('home'))
            ->assertSee(e(route('teacher.scores.show', ['assignment' => $this->assignment, 'semester' => $this->semester->id])), false)
            ->assertSee(e(route('teacher.subject.stats', ['assignment' => $this->assignment, 'semester' => $this->semester->id])), false);
    }

    public function test_quan_tri_van_thay_trang_chu_cu(): void
    {
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Khóa điểm học kỳ')
            ->assertDontSee('Tiết dạy hôm nay');
    }
}
