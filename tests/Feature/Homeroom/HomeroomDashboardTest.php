<?php

namespace Tests\Feature\Homeroom;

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
use App\Models\User;
use App\Services\Homeroom\ClassAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeroomDashboardTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private User $teacherUser;

    /** @var list<Subject> */
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);

        foreach (range(1, 6) as $i) {
            $subject = Subject::forceCreate([
                'school_id' => $this->school->id, 'code' => "M{$i}", 'name' => "Mon M{$i}", 'type' => SubjectType::Scored,
            ]);
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => 70]);
            $this->subjects[] = $subject;
        }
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

    private function student(string $code, ?string $value): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
        ]);

        if ($value !== null) {
            foreach ($this->subjects as $subject) {
                Score::create([
                    'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
                    'semester_id' => $this->semester->id, 'type' => ScoreType::Midterm, 'seq' => 1,
                    'value' => $value, 'score_date' => '2026-10-01', 'status' => ScoreStatus::Published,
                ]);
            }
        }

        return $student;
    }

    private function showUrl(): string
    {
        return route('teacher.homeroom.show', ['schoolClass' => $this->class, 'semester' => $this->semester->id]);
    }

    public function test_canh_bao_chi_gom_em_co_van_de_va_xep_nang_nhat_truoc(): void
    {
        $this->student('HS001', '8');
        $low = $this->student('HS002', '4');
        $this->student('HS003', null);

        $alerts = (new ClassAlertService())->forClass($this->class, $this->semester);

        $this->assertCount(1, $alerts);
        $this->assertSame($low->id, $alerts[0]['student']->id);
        $this->assertSame(6, $alerts[0]['count']);
        $this->assertSame('below_pass', $alerts[0]['top']->kind->value);
    }

    public function test_giao_vien_chu_nhiem_xem_duoc_dashboard(): void
    {
        $this->student('HS001', '8');
        $this->student('HS002', '4');

        $this->actingAs($this->teacherUser)
            ->get($this->showUrl())
            ->assertOk()
            ->assertViewIs('teacher.homeroom.show')
            ->assertSee('Lớp chủ nhiệm 12A1')
            ->assertSee('Phân bố kết quả học tập')
            ->assertSee('Học sinh cần quan tâm')
            ->assertSee('Hoc sinh HS002')
            ->assertSee('Điểm các môn của lớp')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('6,0');
    }

    public function test_lop_khong_co_diem_van_mo_duoc(): void
    {
        $this->student('HS001', null);

        $this->actingAs($this->teacherUser)
            ->get($this->showUrl())
            ->assertOk()
            ->assertSee('Chưa có đủ điểm đã công bố');
    }

    public function test_giao_vien_khac_va_vai_tro_khac_bi_403(): void
    {
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->showUrl())->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->showUrl())->assertForbidden();
        }
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get($this->showUrl())->assertRedirect(route('login'));
    }

    public function test_trang_chu_chuyen_toi_lop_va_giao_vien_khong_chu_nhiem_bi_403(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.homeroom.index'))
            ->assertRedirect(route('teacher.homeroom.show', $this->class));

        [$other] = $this->teacher('GV002');
        $this->actingAs($other)->get(route('teacher.homeroom.index'))->assertForbidden();
    }

    public function test_muc_menu_chi_hien_voi_giao_vien_chu_nhiem(): void
    {
        $link = 'href="'.route('teacher.homeroom.index').'"';
        [$other] = $this->teacher('GV002');

        $this->actingAs($this->teacherUser)->get(route('notifications.index'))->assertOk()->assertSee($link, false)->assertSee('Lớp chủ nhiệm');
        $this->actingAs($other)->get(route('notifications.index'))->assertOk()->assertDontSee($link, false);
    }
}