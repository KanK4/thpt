<?php

namespace Tests\Feature\Imports;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Imports\ImportTemplateBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Tests\TestCase;

/** Tệp Excel mẫu (nhập học sinh, nhập thời khóa biểu) và nhập từ tệp .xlsx. */
class ExcelTemplateTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private SchoolClass $class;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        $this->year = AcademicYear::forceCreate(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $this->class = SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => '12A1', 'grade_level' => 12]);
    }

    private function download(string $route): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mau').'.xlsx';
        file_put_contents($path, $this->actingAs($this->admin)->get(route($route))->assertOk()->streamedContent());

        return $path;
    }

    public function test_mau_hoc_sinh_co_o_chon_lop_va_dinh_dang_van_ban(): void
    {
        $book = IOFactory::load($this->download('admin.students.import.template.xlsx'));
        $sheet = $book->getSheet(0);

        $this->assertSame('DanhSach', $sheet->getTitle());
        $this->assertSame(['Mã học sinh', 'Họ tên', 'Ngày sinh', 'Giới tính', 'Số điện thoại', 'Lớp'], array_map(fn ($c) => $sheet->getCell([$c, 1])->getValue(), range(1, 6)));
        $this->assertSame('12A1', $sheet->getCell('F2')->getValue());
        $this->assertSame('@', $sheet->getStyle('A500')->getNumberFormat()->getFormatCode());
        $this->assertSame('list', $sheet->getCell('F5')->getDataValidation()->getType());
        $this->assertContains('Hướng dẫn', $book->getSheetNames());
    }

    public function test_dien_mau_roi_tai_len_lai_xem_truoc_dung(): void
    {
        $path = $this->download('admin.students.import.template.xlsx');
        $book = IOFactory::load($path);
        $sheet = $book->getSheet(0);
        $sheet->setCellValueExplicit('A2', '001', 's');
        $sheet->setCellValueExplicit('B2', 'Nguyen Van An', 's');
        $sheet->setCellValueExplicit('C2', '15/03/2008', 's');
        // Dòng 3: ngày nhập đúng kiểu ngày của Excel.
        $sheet->setCellValueExplicit('A3', '002', 's');
        $sheet->setCellValueExplicit('B3', 'Tran Thi Binh', 's');
        $sheet->setCellValue('C3', Date::stringToExcel('2008-07-01'));
        $sheet->getStyle('C3')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => new UploadedFile($path, 'ds.xlsx', null, null, true),
        ])->assertRedirect(route('admin.students.import.preview'));

        $this->actingAs($this->admin)->get(route('admin.students.import.preview'))
            ->assertOk()->assertSee('Nguyen Van An')->assertSee('Tran Thi Binh');

        $this->actingAs($this->admin)->post(route('admin.students.import.confirm'))->assertRedirect();

        $this->assertSame('2008-03-15', Student::query()->where('student_code', '001')->firstOrFail()->date_of_birth->toDateString());
        $this->assertSame('2008-07-01', Student::query()->where('student_code', '002')->firstOrFail()->date_of_birth->toDateString());
    }

    public function test_tep_excel_hong_bi_bao_loi(): void
    {
        $this->actingAs($this->admin)->post(route('admin.students.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('hong.xlsx', 'khong phai excel'),
        ])->assertSessionHasErrors('file');
    }

    public function test_mau_thoi_khoa_bieu_lay_lop_mon_giao_vien_that(): void
    {
        $subject = Subject::create(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => 'score']);
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'teacher_code' => 'GV9', 'full_name' => 'Giao vien']);

        $book = app(ImportTemplateBuilder::class)->timetable($this->school);
        $catalog = $book->getSheetByName('DanhMuc');
        $values = [];
        foreach ($catalog->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $values[] = $cell->getValue();
            }
        }

        $this->assertContains('12A1', $values);
        $this->assertContains('TOAN', $values);
        $this->assertContains('GV9', $values);
        $this->assertSame('lop', $book->getSheet(0)->getCell('A1')->getValue());

        $this->actingAs($this->admin)->get(route('admin.timetable.classes.import.template.xlsx'))->assertOk();
    }

    public function test_nhap_thoi_khoa_bieu_tu_tep_xlsx(): void
    {
        $semester = Semester::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);
        $path = $this->download('admin.timetable.classes.import.template.xlsx');

        $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.preview'), [
            'hk' => $semester->id,
            'file' => new UploadedFile($path, 'tkb.xlsx', null, null, true),
        ])->assertOk()->assertSee('Không tìm thấy giáo viên')->assertDontSee('Thiếu cột');
    }

    public function test_hoc_sinh_khong_vao_duoc_tai_mau(): void
    {
        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $this->actingAs($teacher)->get(route('admin.students.import.template.xlsx'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.timetable.classes.import.template.xlsx'))->assertForbidden();
    }
}
