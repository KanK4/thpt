<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AnnouncementType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bộ thiết kế chung: design.css được nạp trước css riêng ở layout học sinh và guest; chuông chỉ hiện số khi có tin chưa đọc.
 */
class DesignLayoutTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A2',
            'grade_level' => 12,
        ]);
        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $year->id,
        ]);
    }

    private function dashboard(): string
    {
        return $this->actingAs($this->studentUser)
            ->get(route('student.dashboard', $this->student))
            ->assertOk()
            ->getContent();
    }

    public function test_layout_hoc_sinh_nap_design_css_truoc_student_css(): void
    {
        $content = $this->dashboard();

        $design = strpos($content, 'css/design.css');
        $student = strpos($content, 'css/student.css');

        $this->assertNotFalse($design);
        $this->assertNotFalse($student);
        $this->assertLessThan($student, $design);
    }

    public function test_layout_guest_nap_design_css_truoc_student_va_auth_css(): void
    {
        $content = $this->get(route('login'))->assertOk()->getContent();

        $design = strpos($content, 'css/design.css');

        $this->assertNotFalse($design);
        $this->assertLessThan(strpos($content, 'css/student.css'), $design);
        $this->assertLessThan(strpos($content, 'css/auth.css'), $design);
    }

    public function test_chuong_khong_chua_doc_thi_khong_hien_so_nhung_van_doc_duoc_bang_aria_label(): void
    {
        $content = $this->dashboard();

        $this->assertStringContainsString('Thông báo, 0 chưa đọc', $content);
        $this->assertStringNotContainsString('<span class="n"', $content);
    }

    public function test_chuong_co_tin_chua_doc_thi_hien_so(): void
    {
        (new AnnouncementService())->createForUsers(
            $this->school->id,
            null,
            AnnouncementType::General,
            'Tin A',
            'Noi dung Tin A',
            null,
            [$this->studentUser->id],
        );

        $content = $this->dashboard();

        $this->assertStringContainsString('Thông báo, 1 chưa đọc', $content);
        $this->assertStringContainsString('<span class="n" aria-hidden="true">1</span>', $content);
    }
}