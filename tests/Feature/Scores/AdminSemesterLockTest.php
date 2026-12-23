<?php

namespace Tests\Feature\Scores;

use App\Enums\ActivityAction;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang khóa và mở khóa điểm học kỳ của quản trị trường qua HTTP thật:
 * route, EnsureRole, can:lock/unlock,semester, SemesterPolicy (trong SemesterLockService), controller và view.
 */
class AdminSemesterLockTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $currentYear;

    private Semester $current1;

    private Semester $current2;

    private Semester $old1;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->currentYear = $this->academicYear($this->school, '2026-2027', '2026-09-05', '2027-05-31', true);
        $oldYear = $this->academicYear($this->school, '2025-2026', '2025-09-05', '2026-05-31', false);

        $this->current1 = $this->semesterOf($this->school, $this->currentYear, 1, '2026-09-05', '2027-01-15');
        $this->current2 = $this->semesterOf($this->school, $this->currentYear, 2, '2027-01-25', '2027-05-31');
        $this->old1 = $this->semesterOf($this->school, $oldYear, 1, '2025-09-05', '2026-01-15', locked: true);

        $this->admin = $this->user('admin');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function user(string $state, ?School $school = null): User
    {
        return User::factory()->passwordChanged()->{$state}()->create(['school_id' => ($school ?? $this->school)->id]);
    }

    private function academicYear(School $school, string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $school->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_current' => $current,
        ]);
    }

    private function semesterOf(
        School $school,
        AcademicYear $year,
        int $number,
        string $start,
        string $end,
        bool $locked = false,
    ): Semester {
        return Semester::forceCreate([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
            'grades_locked_at' => $locked ? now() : null,
        ]);
    }

    private function foreignSemester(): Semester
    {
        $other = School::factory()->create();
        $year = $this->academicYear($other, '2026-2027', '2026-09-05', '2027-05-31', true);

        return $this->semesterOf($other, $year, 1, '2026-09-05', '2027-01-15');
    }

    private function draftScores(Semester $semester, int $count): void
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);

        for ($seq = 1; $seq <= $count; $seq++) {
            Score::create([
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'type' => ScoreType::Regular,
                'seq' => $seq,
                'value' => '7.00',
                'score_date' => '2026-10-01',
                'status' => ScoreStatus::Draft,
            ]);
        }
    }

    /** @return array<string, User> những tài khoản không phải admin của trường */
    private function nonAdminUsers(): array
    {
        return [
            'giao vien' => $this->user('teacher'),
            'hoc sinh' => $this->user('student'),
            'phu huynh' => $this->user('guardian'),
        ];
    }

    // ---------------------------------------------------------------- danh sách học kỳ

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('admin.semesters.index'))->assertRedirect(route('login'));
    }

    public function test_admin_thay_hoc_ky_cua_truong_minh_nam_hoc_moi_truoc(): void
    {
        $this->foreignSemester();

        $response = $this->actingAs($this->admin)->get(route('admin.semesters.index'));

        $response->assertOk()->assertViewIs('admin.semesters.index');
        $this->assertSame(
            [$this->current1->id, $this->current2->id, $this->old1->id],
            $response->viewData('semesters')->modelKeys(),
        );
    }

    public function test_danh_sach_hien_so_o_diem_nhap_cua_tung_hoc_ky(): void
    {
        $this->draftScores($this->current1, 2);

        $drafts = $this->actingAs($this->admin)->get(route('admin.semesters.index'))->viewData('drafts');

        $this->assertSame(2, (int) $drafts->get($this->current1->id));
        $this->assertNull($drafts->get($this->current2->id));
    }

    public function test_danh_sach_hien_nut_khoa_cho_hoc_ky_dang_mo_va_nut_mo_khoa_cho_hoc_ky_da_khoa(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.semesters.index'))
            ->assertOk()
            ->assertSee(route('admin.semesters.lock', $this->current1), false)
            ->assertSee(route('admin.semesters.unlock', $this->old1), false)
            ->assertDontSee(route('admin.semesters.unlock', $this->current1), false)
            ->assertDontSee(route('admin.semesters.lock', $this->old1), false);
    }

    public function test_vai_tro_khac_admin_bi_403_o_trang_danh_sach(): void
    {
        foreach ($this->nonAdminUsers() as $who => $user) {
            $this->actingAs($user)->get(route('admin.semesters.index'))->assertForbidden();
        }
    }

    public function test_trang_chu_chi_hien_nut_khoa_diem_cho_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.semesters.index'), false);

        $this->actingAs($this->user('teacher'))
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('admin.semesters.index'), false);
    }

    // ---------------------------------------------------------------- khóa

    public function test_admin_khoa_hoc_ky_va_ghi_nhat_ky(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.semesters.lock', $this->current2))
            ->assertRedirect(route('admin.semesters.index'))
            ->assertSessionHas('status', 'Đã khóa điểm học kỳ 2 năm học 2026-2027.');

        $this->assertTrue($this->current2->fresh()->isLocked());

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::SemesterLocked->value, $log->action);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame($this->current2->id, $log->subject_id);
    }

    public function test_khoa_bao_so_diem_nhap_con_lai(): void
    {
        $this->draftScores($this->current1, 2);

        $this->actingAs($this->admin)
            ->post(route('admin.semesters.lock', $this->current1))
            ->assertRedirect(route('admin.semesters.index'))
            ->assertSessionHas('status', 'Đã khóa điểm học kỳ 1 năm học 2026-2027. Còn 2 điểm nháp chưa công bố.');

        $this->assertSame(2, Score::query()->where('status', ScoreStatus::Draft->value)->count());
    }

    public function test_khoa_hoc_ky_da_khoa_thi_bao_loi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.semesters.lock', $this->old1))
            ->assertSessionHasErrors('semester');

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_admin_truong_khac_khong_khoa_duoc(): void
    {
        $foreign = $this->foreignSemester();

        $this->actingAs($this->admin)->post(route('admin.semesters.lock', $foreign))->assertForbidden();

        $this->assertFalse($foreign->fresh()->isLocked());
    }

    public function test_vai_tro_khac_admin_khong_khoa_duoc(): void
    {
        foreach ($this->nonAdminUsers() as $user) {
            $this->actingAs($user)->post(route('admin.semesters.lock', $this->current1))->assertForbidden();
        }

        $this->assertFalse($this->current1->fresh()->isLocked());
    }

    // ---------------------------------------------------------------- mở khóa

    public function test_admin_mo_khoa_kem_ly_do_va_ghi_nhat_ky(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.semesters.unlock', $this->old1), ['reason' => 'Sua diem nhap nham'])
            ->assertRedirect(route('admin.semesters.index'))
            ->assertSessionHas('status', 'Đã mở khóa điểm học kỳ 1 năm học 2025-2026.');

        $this->assertFalse($this->old1->fresh()->isLocked());

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::SemesterUnlocked->value, $log->action);
        $this->assertSame('Sua diem nhap nham', $log->details['reason']);
        $this->assertSame($this->admin->id, $log->user_id);
    }

    public function test_mo_khoa_thieu_hoac_sai_do_dai_ly_do_thi_bao_loi(): void
    {
        foreach ([null, '', 'abc', '   ab   ', str_repeat('a', 256)] as $bad) {
            $this->actingAs($this->admin)
                ->post(route('admin.semesters.unlock', $this->old1), ['reason' => $bad])
                ->assertSessionHasErrors('reason');
        }

        $this->assertTrue($this->old1->fresh()->isLocked());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_mo_khoa_hoc_ky_chua_khoa_thi_bao_loi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.semesters.unlock', $this->current1), ['reason' => 'Mo khoa nham'])
            ->assertSessionHasErrors('semester');

        $this->assertSame(0, ActivityLog::query()->count());
    }

    public function test_admin_truong_khac_khong_mo_khoa_duoc(): void
    {
        $foreign = $this->foreignSemester();
        $foreign->forceFill(['grades_locked_at' => now()])->save();

        $this->actingAs($this->admin)
            ->post(route('admin.semesters.unlock', $foreign), ['reason' => 'Sua diem nhap nham'])
            ->assertForbidden();

        $this->assertTrue($foreign->fresh()->isLocked());
    }

    public function test_vai_tro_khac_admin_khong_mo_khoa_duoc(): void
    {
        foreach ($this->nonAdminUsers() as $user) {
            $this->actingAs($user)
                ->post(route('admin.semesters.unlock', $this->old1), ['reason' => 'Sua diem nhap nham'])
                ->assertForbidden();
        }

        $this->assertTrue($this->old1->fresh()->isLocked());
    }
}
