<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Khung giao diện học sinh: khối người dùng là người đăng nhập (không phải học sinh đang xem)
 * và nút Đăng xuất là form POST có CSRF.
 */
class StudentLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->studentUser = User::factory()->passwordChanged()->student()
            ->create(['school_id' => $school->id, 'full_name' => 'Tai Khoan Hoc Sinh']);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()
            ->create(['school_id' => $school->id, 'full_name' => 'Phu Huynh Tran']);

        $this->student = Student::create([
            'school_id' => $school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $class = SchoolClass::forceCreate([
            'school_id' => $school->id,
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

    private function page(User $user): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->get(route('student.dashboard', $this->student))->assertOk();
    }

    public function test_hoc_sinh_thay_ten_tai_khoan_cua_minh_kem_ma_va_lop(): void
    {
        $this->page($this->studentUser)
            ->assertSee('Tai Khoan Hoc Sinh')
            ->assertSee('HS001 · 12A2')
            ->assertSee('aria-hidden="true">TS</span>', false)
            ->assertDontSee('Xem: Hoc sinh HS001');
    }

    public function test_phu_huynh_thay_ten_minh_va_ten_con_dang_xem(): void
    {
        $this->page($this->guardianUser)
            ->assertSee('Phu Huynh Tran')
            ->assertSee('Xem: Hoc sinh HS001')
            ->assertDontSee('HS001 · 12A2');
    }

    public function test_dang_xuat_la_form_post_co_csrf(): void
    {
        $content = $this->page($this->studentUser)->getContent();

        $this->assertMatchesRegularExpression(
            '/<form method="POST" action="'.preg_quote(route('logout'), '/').'">\s*<input type="hidden" name="_token"/',
            $content,
        );
        $this->assertStringNotContainsString('<li class="out"><a', $content);
    }
}