<?php

namespace Tests\Feature\Teaching;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tiến độ nhập điểm và so sánh các lớp cùng môn của giáo viên (ưu tiên 5a). Môn 35 tiết nên có 2 cột TX, tổng 4 cột mỗi em. */
class TeacherProgressTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $hk1;

    private User $teacherUser;

    private Teacher $teacher;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->hk1 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');

        $this->math = Subject::create([
            'school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Mon Toan Thu',
            'type' => SubjectType::Scored, 'is_elective' => false,
        ]);
        SubjectLevel::forceCreate(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 35]);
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

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => $name, 'grade_level' => 12, 'homeroom_teacher_id' => null,
        ]);
    }

    private function assign(SchoolClass $class): TeachingAssignment
    {
        return TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'class_id' => $class->id, 'subject_id' => $this->math->id,
        ]);
    }

    private function studentIn(SchoolClass $class, string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function score(Student $student, ScoreType $type, int $seq, string $value, ScoreStatus $status): void
    {
        Score::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $this->math->id,
            'semester_id' => $this->hk1->id, 'type' => $type, 'seq' => $seq, 'value' => $value,
            'score_date' => '2026-10-01', 'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    /** Đủ 2 TX, GK, CK đã công bố cùng một giá trị nên ĐTB môn đúng bằng giá trị đó. */
    private function give(Student $student, string $value): void
    {
        foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
            $this->score($student, $type, $seq, $value, ScoreStatus::Published);
        }
    }

    private function url(): string
    {
        return route('teacher.progress.index', ['semester' => $this->hk1->id]);
    }

    public function test_dem_dung_tien_do_nhap_va_cong_bo(): void
    {
        $class = $this->classNamed('12A1');
        $this->assign($class);
        $a = $this->studentIn($class, 'HS001');
        $b = $this->studentIn($class, 'HS002');

        $this->give($a, '8.00');
        $this->score($b, ScoreType::Regular, 1, '6.00', ScoreStatus::Draft);

        $response = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertViewIs('teacher.progress.index')
            ->assertSee('Tiến độ nhập điểm')
            ->assertSee('Cần công bố');

        $data = $response->viewData('data');
        $row = $data['progress'][0];

        $this->assertSame('score', $row['kind']);
        $this->assertSame(2, $row['students']);
        $this->assertSame(8, $row['expected']);
        $this->assertSame(4, $row['published']);
        $this->assertSame(1, $row['draft']);
        $this->assertSame(3, $row['empty']);
        $this->assertSame(63, $row['entered_percent']);
        $this->assertSame(50, $row['published_percent']);
        $this->assertSame(['published' => 4, 'draft' => 1, 'empty' => 3], $data['totals']);
    }

    public function test_diem_cua_lop_khac_khong_lam_lech_so_dem(): void
    {
        $class = $this->classNamed('12A1');
        $other = $this->classNamed('12A2');
        $this->assign($class);
        $this->studentIn($class, 'HS001');
        $outsider = $this->studentIn($other, 'HS002');

        $this->give($outsider, '9.00');

        $row = $this->actingAs($this->teacherUser)->get($this->url())->assertOk()->viewData('data')['progress'][0];

        $this->assertSame(0, $row['published']);
        $this->assertSame(4, $row['empty']);
    }

    public function test_mon_nhan_xet_khong_tinh_tien_do(): void
    {
        $class = $this->classNamed('12A1');
        $pe = Subject::create([
            'school_id' => $this->school->id, 'code' => 'GDTC', 'name' => 'Mon The Duc',
            'type' => SubjectType::Commented, 'is_elective' => false,
        ]);
        TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'class_id' => $class->id, 'subject_id' => $pe->id,
        ]);
        $this->studentIn($class, 'HS001');

        $data = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Môn nhận xét hoặc môn không nhập điểm số')
            ->viewData('data');

        $this->assertSame('none', $data['progress'][0]['kind']);
        $this->assertSame(['published' => 0, 'draft' => 0, 'empty' => 0], $data['totals']);
    }

    public function test_so_sanh_hai_lop_cung_mon_xep_lop_diem_cao_truoc(): void
    {
        $first = $this->classNamed('12A1');
        $second = $this->classNamed('12A2');
        $this->assign($first);
        $this->assign($second);

        $this->give($this->studentIn($first, 'HS001'), '4.00');
        $this->give($this->studentIn($second, 'HS002'), '8.00');

        $response = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('So sánh các lớp cùng môn')
            ->assertSee('8,0')
            ->assertSee('4,0');

        $groups = $response->viewData('data')['comparison'];

        $this->assertCount(1, $groups);
        $this->assertSame('Mon Toan Thu', $groups[0]['subject']);
        $this->assertSame(['12A2', '12A1'], array_column($groups[0]['rows'], 'class'));
        $this->assertSame(['8.0', '4.0'], array_column($groups[0]['rows'], 'average'));
        $this->assertSame([0, 1], array_column($groups[0]['rows'], 'below'));
        $this->assertSame(100, $groups[0]['rows'][1]['below_percent']);
    }

    public function test_chi_mot_lop_thi_khong_co_nhom_so_sanh(): void
    {
        $class = $this->classNamed('12A1');
        $this->assign($class);
        $this->give($this->studentIn($class, 'HS001'), '8.00');

        $response = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có môn nào bạn dạy từ hai lớp trở lên');

        $this->assertSame([], $response->viewData('data')['comparison']);
    }

    public function test_giao_vien_chua_co_phan_cong_thi_bao_chua_co(): void
    {
        $this->assign($this->classNamed('12A1'));
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->url())
            ->assertOk()
            ->assertSee('chưa có phân công dạy nào')
            ->assertDontSee('12A1');
    }

    public function test_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->url())->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_ky_la_thi_dung_hoc_ky_mac_dinh_khong_loi(): void
    {
        $this->assign($this->classNamed('12A1'));

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.progress.index', ['semester' => 999999]))
            ->assertOk();
    }

    public function test_trang_nhap_diem_co_lien_ket_den_tien_do(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.progress.index'), false)
            ->assertSee('Tiến độ nhập điểm và so sánh các lớp');
    }
}
