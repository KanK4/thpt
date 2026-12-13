<?php

namespace Tests\Feature\Dashboard;

use App\Enums\HomeworkKind;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang "Lịch bài tập & kiểm tra" của học sinh qua HTTP thật: quyền xem, sắp tới và đã qua,
 * nhãn loại, tiết, đúng lớp, menu. Không còn nhãn "Đã hoàn thành" và "Đã quá hạn".
 * Dùng thời điểm cố định 2026-11-24 10:00 (không phụ thuộc ngày máy).
 */
class StudentHomeworkTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private Subject $math;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->class = $this->classNamed('12A1');

        $this->studentUser = User::factory()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
        ]);

        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);

        $teacherUser = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $this->teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    private function homework(
        string $title,
        string $date,
        ?SchoolClass $class = null,
        HomeworkKind $kind = HomeworkKind::Homework,
        ?Period $period = null,
    ): Homework {
        return Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'kind' => $kind,
            'period_id' => $period?->id,
            'title' => $title,
            'description' => 'Mo ta '.$title,
            'due_at' => $date.' 00:00:00',
        ]);
    }

    private function url(): string
    {
        return route('student.homework', $this->student);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_trang_bai_tap(): void
    {
        $otherUser = User::factory()->student()->create(['school_id' => $this->school->id]);
        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $otherUser->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->actingAs($otherUser)->get($this->url())->assertForbidden();
    }

    public function test_hoc_sinh_thay_muc_sap_toi_va_muc_da_qua(): void
    {
        $this->homework('Muc sap toi', '2026-11-27');
        $this->homework('Muc da qua', '2026-11-20');

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertViewIs('student.homework')
            ->assertSee('Giáo viên báo cho lớp 12A1')
            ->assertSee('Muc sap toi')
            ->assertSee('27/11/2026')
            ->assertSee('Mo ta Muc sap toi')
            ->assertSee('Muc da qua')
            ->assertSee('20/11/2026')
            ->assertSee('Đã qua (1 ngày)');
        $this->assertCount(1, $response->viewData('homework')['upcoming']);
        $this->assertCount(1, $response->viewData('homework')['past']);
    }

    public function test_hien_nhan_loai_va_tiet(): void
    {
        $period = Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => 2,
            'start_time' => '07:50:00',
            'end_time' => '08:35:00',
        ]);
        $this->homework('Kiem tra 15 phut', '2026-11-27', kind: HomeworkKind::Test, period: $period);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Kiem tra 15 phut')
            ->assertSee('Kiểm tra')
            ->assertSee('Tiết 2 · 07:50–08:35');
    }

    public function test_ngay_hom_nay_co_huy_hieu_hom_nay(): void
    {
        $this->homework('Muc hom nay', '2026-11-24');

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Muc hom nay')
            ->assertSee('Hôm nay');
    }

    public function test_khong_con_nhan_da_hoan_thanh_va_da_qua_han(): void
    {
        $this->homework('Muc sap toi', '2026-11-27');
        $this->homework('Muc da qua', '2026-11-20');

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Đã hoàn thành')
            ->assertDontSee('Đã quá hạn');
    }

    public function test_khong_co_muc_nao_thi_bao_nhe_nhang_va_khong_hien_phan_da_qua(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có lịch bài tập hoặc kiểm tra sắp tới.')
            ->assertDontSee('Đã qua (');
    }

    public function test_khong_hien_muc_cua_lop_khac(): void
    {
        $this->homework('Muc lop khac', '2026-11-27', $this->classNamed('12A2'));

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Muc lop khac');
    }

    public function test_phu_huynh_thay_muc_cua_con(): void
    {
        $this->homework('Muc sap toi', '2026-11-27');

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Muc sap toi');
    }

    public function test_menu_tro_toi_route_that_duoc_danh_dau_dang_xem_va_doi_ten(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
        $this->assertStringContainsString('Lịch bài tập &amp; kiểm tra', $content);
    }
}