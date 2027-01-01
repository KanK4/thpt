<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Goal;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang Mục tiêu của học sinh qua HTTP thật: quyền xem, quyền ghi, đặt, sửa, xóa mục tiêu, menu.
 */
class StudentGoalTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-22 09:00:00');

        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => '12A2',
            'grade_level' => 12,
        ]);
        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
        ]);

        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function url(array $query = []): string
    {
        return route('student.goals', ['student' => $this->student] + $query);
    }

    private function storeUrl(): string
    {
        return route('student.goals.store', $this->student);
    }

    private function goal(Student $student, ?Subject $subject, string $value = '8.00'): Goal
    {
        return Goal::create([
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->year->id,
            'semester_id' => $this->semester->id,
            'subject_id' => $subject?->id,
            'target_value' => $value,
        ]);
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'semester_id' => $this->semester->id,
            'subject_id' => '',
            'target_value' => '8,5',
        ], $override);
    }

    // ---------------------------------------------------------------- xem

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_trang_muc_tieu(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $otherUser->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->actingAs($otherUser)->get($this->url())->assertForbidden();
    }

    public function test_hoc_sinh_thay_form_va_muc_tieu_da_dat(): void
    {
        $this->goal($this->student, null, '8.00');

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertViewIs('student.goals')
            ->assertSee('name="target_value"', false)
            ->assertSee('Điểm trung bình chung')
            ->assertSee('8,0');
        $this->assertSame($this->semester->id, $response->viewData('semester')->id);
        $this->assertCount(1, $response->viewData('goals'));
    }

    public function test_xem_hoc_ky_khac_van_tinh_tien_do_theo_diem_hoc_ky_do(): void
    {
        $second = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 2,
            'start_date' => '2027-01-16',
            'end_date' => '2027-05-31',
        ]);
        // Học kỳ 2 cũng có điểm nên là kỳ mặc định của DashboardService; trang đang xem học kỳ 1.
        foreach ([$this->semester, $second] as $semester) {
            foreach ([[ScoreType::Regular, 1], [ScoreType::Regular, 2], [ScoreType::Regular, 3], [ScoreType::Midterm, 1], [ScoreType::Final, 1]] as [$type, $seq]) {
                Score::create([
                    'school_id' => $this->school->id,
                    'student_id' => $this->student->id,
                    'subject_id' => $this->math->id,
                    'semester_id' => $semester->id,
                    'type' => $type,
                    'seq' => $seq,
                    'value' => '9',
                    'score_date' => '2026-10-01',
                    'status' => ScoreStatus::Published,
                    'published_at' => now(),
                ]);
            }
        }
        $this->goal($this->student, $this->math);

        $this->actingAs($this->studentUser)->get($this->url(['semester' => $this->semester->id]))
            ->assertOk()
            ->assertSee('Đã đạt')
            ->assertDontSee('Chưa có điểm công bố');
    }

    public function test_chua_dat_muc_tieu_thi_bao_nhe_nhang(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Bạn chưa đặt mục tiêu chung cho học kỳ này.');
    }

    public function test_phu_huynh_xem_duoc_nhung_khong_thay_form_va_nut_xoa(): void
    {
        $goal = $this->goal($this->student, null);

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Điểm trung bình chung')
            ->assertDontSee('name="target_value"', false)
            ->assertDontSee('method="POST" action="'.$this->storeUrl().'"', false)
            ->assertDontSee(route('student.goals.destroy', [$this->student, $goal]), false);
    }

    public function test_menu_muc_tieu_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    // ---------------------------------------------------------------- đặt mục tiêu

    public function test_hoc_sinh_dat_muc_tieu_dtb_chung_bang_dau_phay(): void
    {
        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload())
            ->assertRedirect($this->url(['semester' => $this->semester->id]))
            ->assertSessionHas('status', 'Đã lưu mục tiêu.');

        $goal = Goal::query()->sole();
        $this->assertNull($goal->subject_id);
        $this->assertSame('8.50', $goal->target_value);
        $this->assertSame($this->student->id, $goal->student_id);
    }

    public function test_hoc_sinh_dat_muc_tieu_mot_mon_va_dat_lai_thi_sua(): void
    {
        $this->actingAs($this->studentUser)->post($this->storeUrl(), $this->payload(['subject_id' => $this->math->id, 'target_value' => '9']));
        $this->actingAs($this->studentUser)->post($this->storeUrl(), $this->payload(['subject_id' => $this->math->id, 'target_value' => '9,5']));

        $this->assertSame(1, Goal::query()->count());
        $this->assertSame('9.50', Goal::query()->sole()->target_value);
        $this->assertSame($this->math->id, Goal::query()->sole()->subject_id);
    }

    public function test_muc_tieu_sai_thi_bao_loi_va_khong_luu(): void
    {
        foreach (['', 'abc', '7,55', '11', '0,5'] as $bad) {
            $this->actingAs($this->studentUser)
                ->post($this->storeUrl(), $this->payload(['target_value' => $bad]))
                ->assertSessionHasErrors('target_value');
        }

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_hoc_ky_ngoai_danh_sach_thi_404(): void
    {
        $oldYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2025-2026',
            'start_date' => '2025-09-05',
            'end_date' => '2026-05-31',
            'is_current' => false,
        ]);
        $old = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $oldYear->id,
            'number' => 1,
            'start_date' => '2025-09-05',
            'end_date' => '2026-01-15',
        ]);

        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload(['semester_id' => $old->id]))
            ->assertNotFound();

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_phu_huynh_va_admin_khong_dat_duoc_muc_tieu(): void
    {
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        foreach ([$this->guardianUser, $admin] as $user) {
            $this->actingAs($user)->post($this->storeUrl(), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_hoc_sinh_khac_khong_dat_duoc_muc_tieu_cho_ban(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->actingAs($otherUser)->post($this->storeUrl(), $this->payload())->assertForbidden();

        $this->assertSame(0, Goal::query()->count());
    }

    // ---------------------------------------------------------------- xóa mục tiêu

    public function test_hoc_sinh_xoa_muc_tieu_cua_minh(): void
    {
        $goal = $this->goal($this->student, null);

        $this->actingAs($this->studentUser)
            ->delete(route('student.goals.destroy', [$this->student, $goal]))
            ->assertRedirect($this->url(['semester' => $this->semester->id]))
            ->assertSessionHas('status', 'Đã xóa mục tiêu.');

        $this->assertSame(0, Goal::query()->count());
    }

    public function test_muc_tieu_cua_hoc_sinh_khac_thi_xoa_tra_404(): void
    {
        $other = Student::create([
            'school_id' => $this->school->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);
        $goal = $this->goal($other, null);

        $this->actingAs($this->studentUser)
            ->delete(route('student.goals.destroy', [$this->student, $goal]))
            ->assertNotFound();

        $this->assertSame(1, Goal::query()->count());
    }

    public function test_phu_huynh_khong_xoa_duoc_muc_tieu(): void
    {
        $goal = $this->goal($this->student, null);

        $this->actingAs($this->guardianUser)
            ->delete(route('student.goals.destroy', [$this->student, $goal]))
            ->assertForbidden();

        $this->assertSame(1, Goal::query()->count());
    }
        // ---------------------------------------------------------------- giao diện

    public function test_diem_chung_la_khung_noi_bat_va_mon_la_the_rieng(): void
    {
        $this->goal($this->student, null, '8.00');
        $this->goal($this->student, $this->math, '9.00');

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('class="gl-hero"', $content);
        $this->assertSame(1, substr_count($content, '<li class="gl-card'));
        $this->assertStringContainsString('Mon TOAN', $content);
        $this->assertStringContainsString('Mục tiêu từng môn (1)', $content);
    }

    public function test_chua_co_muc_tieu_chung_thi_hien_khung_goi_y(): void
    {
        $this->goal($this->student, $this->math, '9.00');

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('chưa đặt mục tiêu chung cho học kỳ này.', $content);
        $this->assertStringContainsString('>?</b>', $content);
    }

    public function test_hoc_ky_la_mot_nut_xo_xuong_khi_co_tu_hai_hoc_ky(): void
    {
        $second = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 2,
            'start_date' => '2027-01-25',
            'end_date' => '2027-05-31',
        ]);

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'class="fdd-btn"'));
        $this->assertStringContainsString('Học kỳ:', $content);
        $this->assertStringContainsString($this->url(['semester' => $second->id]), $content);
    }

    public function test_phu_huynh_khong_thay_nut_xoa_tren_the_mon(): void
    {
        $goal = $this->goal($this->student, $this->math, '9.00');

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Mon TOAN')
            ->assertDontSee(route('student.goals.destroy', [$this->student, $goal]), false);
    }
}