<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\ClassXlsxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Xuất .xlsx bảng điểm lớp của GVCN (nhóm F2). Bỏ qua nếu máy chưa cài phpoffice/phpspreadsheet và extension zip, gd. */
class HomeroomXlsxExportTest extends TestCase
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

    private function xlsxUrl(array $extra = []): string
    {
        return route('teacher.homeroom.scores.export-xlsx', ['schoolClass' => $this->class, 'semester' => $this->semester->id] + $extra);
    }

    private function requireXlsx(): void
    {
        if (! ClassXlsxService::available()) {
            $this->markTestSkipped('Chưa cài phpoffice/phpspreadsheet hoặc thiếu extension zip, gd.');
        }
    }

    public function test_tai_xlsx_la_tep_zip_dung_ten(): void
    {
        $this->requireXlsx();
        $this->student('HS001');

        $response = $this->actingAs($this->teacherUser)->get($this->xlsxUrl())->assertOk();

        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_tai_xlsx_ca_nam_va_loc_mon_khong_loi(): void
    {
        $this->requireXlsx();
        $this->student('HS001');

        $this->actingAs($this->teacherUser)->get($this->xlsxUrl(['period' => 'year']))->assertOk();
        $this->actingAs($this->teacherUser)->get($this->xlsxUrl(['subject' => 9999]))->assertOk();
    }

    public function test_service_ghi_o_dang_chuoi_khong_thanh_cong_thuc(): void
    {
        $this->requireXlsx();

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $rows = [
            ['Mã học sinh', 'Họ và tên', 'Toán', 'ĐTB chung', 'Xếp loại'],
            ['=HS1', '@Nguyen', '4,5', '4,5', 'Chưa đạt'],
        ];

        (new ClassXlsxService())->write($rows, 'Lớp 12A1/HK1', $path);

        $sheet = IOFactory::load($path)->getActiveSheet();
        @unlink($path);

        $this->assertSame('Mã học sinh', $sheet->getCell('A1')->getValue());
        $this->assertSame('=HS1', $sheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertStringNotContainsString('/', $sheet->getTitle());
    }

    public function test_giao_vien_khac_vai_tro_khac_va_khach_bi_chan(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->xlsxUrl())->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->xlsxUrl())->assertForbidden();
        }

        auth()->guard()->logout();
        $this->get($this->xlsxUrl())->assertRedirect(route('login'));
    }
}
