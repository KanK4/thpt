<?php

namespace Tests\Feature\Dashboard;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\HomeworkStatus;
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
 * Trang Bài tập của học sinh qua HTTP thật: quyền xem, hai danh sách, cờ hoàn thành, đúng lớp, menu.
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

    private function homework(string $title, string $dueAt, ?SchoolClass $class = null): Homework
    {
        return Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'title' => $title,
            'description' => 'Mo ta '.$title,
            'due_at' => $dueAt,
        ]);
    }

    private function complete(Homework $homework): void
    {
        HomeworkStatus::forceCreate([
            'homework_id' => $homework->id,
            'student_id' => $this->student->id,
            'completed_at' => '2026-11-20 08:00:00',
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

    public function test_hoc_sinh_thay_bai_sap_den_han_va_bai_qua_han(): void
    {
        $this->homework('Bai sap han', '2026-11-27 17:00:00');
        $this->homework('Bai qua han', '2026-11-20 17:00:00');

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertViewIs('student.homework')
            ->assertSee('Bài tập của lớp 12A1')
            ->assertSee('Bai sap han')
            ->assertSee('Hạn 27/11/2026 17:00')
            ->assertSee('Mo ta Bai sap han')
            ->assertSee('Bai qua han')
            ->assertSee('Hạn 20/11/2026 17:00');
        $this->assertCount(1, $response->viewData('homework')['upcoming']);
        $this->assertCount(1, $response->viewData('homework')['overdue']);
    }

    public function test_bai_sap_den_han_da_hoan_thanh_hien_nhan_chu(): void
    {
        $this->complete($this->homework('Bai da xong', '2026-11-27 17:00:00'));

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Bai da xong')
            ->assertSee('Đã hoàn thành');
    }

    public function test_bai_chua_hoan_thanh_thi_khong_co_nhan_da_hoan_thanh(): void
    {
        $this->homework('Bai chua xong', '2026-11-27 17:00:00');

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Đã hoàn thành');
    }

    public function test_bai_qua_han_da_hoan_thanh_khong_hien(): void
    {
        $this->complete($this->homework('Bai qua han da xong', '2026-11-20 17:00:00'));

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertDontSee('Bai qua han da xong')
            ->assertSee('Bạn không có bài tập nào quá hạn chưa hoàn thành.');
    }

    public function test_khong_co_bai_tap_thi_bao_nhe_nhang(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Hiện không có bài tập nào sắp đến hạn.')
            ->assertSee('Bạn không có bài tập nào quá hạn chưa hoàn thành.');
    }

    public function test_khong_hien_bai_tap_cua_lop_khac(): void
    {
        $this->homework('Bai lop khac', '2026-11-27 17:00:00', $this->classNamed('12A2'));

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Bai lop khac');
    }

    public function test_phu_huynh_thay_bai_tap_cua_con(): void
    {
        $this->homework('Bai sap han', '2026-11-27 17:00:00');

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Bai sap han');
    }

    public function test_menu_bai_tap_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }
}