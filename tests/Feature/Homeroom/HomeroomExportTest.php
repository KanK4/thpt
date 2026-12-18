<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\ConductRating;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\ClassExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Xuất CSV bảng điểm lớp và phiếu điểm cá nhân của GVCN (nhóm F). */
class HomeroomExportTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private Semester $semester2;

    private SchoolClass $class;

    private User $teacherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->semester2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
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

    private function student(string $code, bool $inClass = true): Student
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

    private function csvUrl(array $extra = []): string
    {
        return route('teacher.homeroom.scores.export', ['schoolClass' => $this->class, 'semester' => $this->semester->id] + $extra);
    }

    private function cardUrl(Student $student, array $extra = []): string
    {
        return route('teacher.homeroom.report-card', ['schoolClass' => $this->class, 'studentId' => $student->id, 'semester' => $this->semester->id] + $extra);
    }

    private function rate(Student $student, Semester $semester, string $level, ?string $note, bool $published): void
    {
        ConductRating::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'semester_id' => $semester->id,
            'level' => $level, 'note' => $note, 'rated_by' => $this->teacherUser->id,
            'published_at' => $published ? now() : null,
        ]);
    }

    public function test_tai_csv_co_bom_tieu_de_va_danh_sach_lop(): void
    {
        $this->student('HS001');
        $this->student('HS002');

        $response = $this->actingAs($this->teacherUser)->get($this->csvUrl())->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('"Mã học sinh","Họ và tên"', $body);
        $this->assertStringContainsString('Hoc sinh HS001', $body);
        $this->assertStringContainsString('Hoc sinh HS002', $body);
        $this->assertStringContainsString('Xếp loại', $body);
    }

    public function test_tai_csv_ca_nam_va_loc_mon_khong_loi(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->csvUrl(['period' => 'year']))->assertOk();
        $this->actingAs($this->teacherUser)->get($this->csvUrl(['subject' => 9999]))->assertOk();
    }

    public function test_service_tao_dong_csv_va_chong_injection(): void
    {
        $student = (object) ['student_code' => '=HS1', 'full_name' => '@Nguyen'];
        $matrix = [
            'subjects' => [1 => 'Toán'],
            'comment_subjects' => [2 => 'Thể dục'],
            'rows' => [[
                'student' => $student,
                'cells' => [1 => ['average' => '7.5', 'provisional' => true, 'below' => false]],
                'comments' => [2 => false],
                'overall' => '7.5',
                'provisional' => true,
                'rating' => null,
            ]],
        ];

        $rows = (new ClassExportService())->rows($matrix);

        $this->assertSame(['Mã học sinh', 'Họ và tên', 'Toán', 'Thể dục', 'ĐTB chung', 'Xếp loại'], $rows[0]);
        $this->assertSame(["'=HS1", "'@Nguyen", '7,5*', 'Chưa đạt', '7,5*', 'Chưa xếp loại'], $rows[1]);

        $only = (new ClassExportService())->rows($matrix, 2);
        $this->assertSame(['Mã học sinh', 'Họ và tên', 'Thể dục', 'ĐTB chung', 'Xếp loại'], $only[0]);
    }

    public function test_phieu_diem_mo_duoc_va_chua_chot_ren_luyen(): void
    {
        $a = $this->student('HS001');
        $this->rate($a, $this->semester, 'tot', 'Ghi chu rieng', false);

        $this->actingAs($this->teacherUser)
            ->get($this->cardUrl($a))
            ->assertOk()
            ->assertViewIs('teacher.homeroom.report-card')
            ->assertSee('PHIẾU ĐIỂM CÁ NHÂN')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('In phiếu điểm')
            ->assertSee('Chưa chốt')
            ->assertDontSee('Ghi chu rieng');
    }

    public function test_phieu_diem_hien_ren_luyen_da_chot_va_ca_nam_khi_du_hai_ky(): void
    {
        $a = $this->student('HS001');
        $this->rate($a, $this->semester, 'kha', 'Nhan xet hk1', true);

        $this->actingAs($this->teacherUser)
            ->get($this->cardUrl($a))
            ->assertSee('Khá')
            ->assertSee('Nhan xet hk1');

        // Cả năm cần cả hai học kỳ đã chốt.
        $this->actingAs($this->teacherUser)
            ->get($this->cardUrl($a, ['period' => 'year']))
            ->assertOk()
            ->assertSee('Chưa chốt');

        $this->rate($a, $this->semester2, 'tot', null, true);

        $this->actingAs($this->teacherUser)
            ->get($this->cardUrl($a, ['period' => 'year']))
            ->assertOk()
            ->assertSee('Cả năm');
    }

    public function test_phieu_diem_hoc_sinh_ngoai_lop_thi_404(): void
    {
        $outsider = $this->student('HS900', inClass: false);

        $this->actingAs($this->teacherUser)->get($this->cardUrl($outsider))->assertNotFound();
    }

    public function test_giao_vien_khac_vai_tro_khac_va_khach_bi_chan(): void
    {
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->csvUrl())->assertForbidden();
        $this->actingAs($other)->get($this->cardUrl($a))->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->csvUrl())->assertForbidden();
            $this->actingAs($user)->get($this->cardUrl($a))->assertForbidden();
        }

        auth()->logout();
        $this->get($this->csvUrl())->assertRedirect(route('login'));
    }
}
