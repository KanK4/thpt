<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang Điểm học tập qua HTTP thật: quyền xem, bảng điểm, chỉ điểm đã công bố, chọn kỳ, môn nhận xét, menu.
 * Dùng thời điểm cố định 2026-11-24 (nằm trong học kỳ 1 năm 2026-2027).
 */
class StudentScoresTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70; // 3 cột thường xuyên

    private School $school;

    private AcademicYear $year;

    private Semester $first;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 09:00:00');

        $this->school = School::factory()->create();

        $this->year = $this->yearOf('2026-2027', '2026-09-05', '2027-05-31', true);
        $this->first = $this->semesterOf($this->year, 1, '2026-09-05', '2027-01-15');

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
        $this->enroll($this->student, $this->year, '12A2', 12);

        $this->math = $this->subject('TOAN', 'Mon TOAN');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function yearOf(string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_current' => $current,
        ]);
    }

    private function semesterOf(AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    private function enroll(Student $student, AcademicYear $year, string $className, int $grade): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $className,
            'grade_level' => $grade,
        ]);

        ClassStudent::create(['class_id' => $class->id, 'student_id' => $student->id, 'academic_year_id' => $year->id]);
    }

    private function subject(string $code, string $name, SubjectType $type = SubjectType::Scored): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => $name,
            'type' => $type,
        ]);

        foreach ([11, 12] as $grade) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => self::PERIODS]);
        }

        return $subject;
    }

    private function score(Semester $semester, ScoreType $type, int $seq, string $value, ScoreStatus $status): void
    {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'subject_id' => $this->math->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    /** Toán (8, 7, 9 / GK 6 / CK 9) = 7.9. */
    private function fillMath(Semester $semester, ScoreStatus $status = ScoreStatus::Published): void
    {
        foreach (['8', '7', '9'] as $index => $value) {
            $this->score($semester, ScoreType::Regular, $index + 1, $value, $status);
        }
        $this->score($semester, ScoreType::Midterm, 1, '6', $status);
        $this->score($semester, ScoreType::Final, 1, '9', $status);
    }

    private function url(array $query = []): string
    {
        return route('student.scores', ['student' => $this->student] + $query);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_trang_diem(): void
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

    public function test_hoc_sinh_thay_bang_diem_da_cong_bo(): void
    {
        $this->fillMath($this->first);

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertViewIs('student.scores')
            ->assertSee('Mon TOAN')
            ->assertSee('TX3')
            ->assertSee('7,9')
            ->assertDontSee('tạm tính');
        $this->assertSame($this->first->id, $response->viewData('semester')->id);
        $this->assertSame('7.9', $response->viewData('table')->scored[0]->average);
        $this->assertSame(['8.00', '7.00', '9.00'], $response->viewData('table')->scored[0]->regular);
    }

    public function test_diem_nhap_chua_cong_bo_thi_hien_chua_co_du_lieu(): void
    {
        $this->fillMath($this->first, ScoreStatus::Draft);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có dữ liệu')
            ->assertDontSee('Mon TOAN');
    }

    public function test_thieu_cot_thi_hien_nhan_tam_tinh(): void
    {
        $this->score($this->first, ScoreType::Regular, 1, '8', ScoreStatus::Published);
        $this->score($this->first, ScoreType::Regular, 2, '7', ScoreStatus::Published);
        $this->score($this->first, ScoreType::Midterm, 1, '6', ScoreStatus::Published);
        $this->score($this->first, ScoreType::Final, 1, '9', ScoreStatus::Published);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('7,7')
            ->assertSee('(tạm tính)');
    }

    public function test_phu_huynh_thay_cung_bang_diem_cua_con(): void
    {
        $this->fillMath($this->first);

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Mon TOAN')
            ->assertSee('7,9');
    }

    public function test_mon_nhan_xet_chi_hien_ket_qua_da_cong_bo(): void
    {
        $this->fillMath($this->first);
        $gdtc = $this->subject('GDTC', 'Mon GDTC', SubjectType::Commented);
        $hdtn = $this->subject('HDTN', 'Mon HDTN', SubjectType::Commented);

        foreach ([[$gdtc, ScoreStatus::Published], [$hdtn, ScoreStatus::Draft]] as [$subject, $status]) {
            CommentResult::create([
                'school_id' => $this->school->id,
                'student_id' => $this->student->id,
                'subject_id' => $subject->id,
                'semester_id' => $this->first->id,
                'result' => CommentOutcome::Pass,
                'status' => $status,
            ]);
        }

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Môn nhận xét')
            ->assertSee('Mon GDTC')
            ->assertSee('Đạt')
            ->assertSee('Mon HDTN')
            ->assertSee('Chưa có');
    }

    public function test_chon_hoc_ky_bang_tham_so_va_ky_sai_thi_dung_ky_mac_dinh(): void
    {
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31');

        $chosen = $this->actingAs($this->studentUser)->get($this->url(['semester' => $second->id]));
        $this->assertSame($second->id, $chosen->viewData('semester')->id);

        foreach (['999999', 'abc', '0'] as $bad) {
            $response = $this->actingAs($this->studentUser)->get($this->url(['semester' => $bad]));

            $response->assertOk();
            $this->assertSame($this->first->id, $response->viewData('semester')->id); // kỳ chứa hôm nay
        }
    }

    public function test_danh_sach_ky_gom_ca_nam_hoc_truoc_cua_hoc_sinh(): void
    {
        $oldYear = $this->yearOf('2025-2026', '2025-09-05', '2026-05-31', false);
        $old = $this->semesterOf($oldYear, 2, '2026-01-16', '2026-05-31');
        $this->enroll($this->student, $oldYear, '11A1', 11);

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $this->assertSame([$old->id, $this->first->id], $response->viewData('semesters')->modelKeys());
        $response->assertSee($this->url(['semester' => $old->id]), false);
    }

    public function test_hoc_sinh_chua_co_lop_thi_bao_chua_co_hoc_ky(): void
    {
        $stray = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $profile = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $stray->id,
            'student_code' => 'HS003',
            'full_name' => 'Hoc sinh HS003',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->actingAs($stray)
            ->get(route('student.scores', $profile))
            ->assertOk()
            ->assertSee('Chưa có học kỳ nào để hiển thị.');
    }

    public function test_menu_diem_hoc_tap_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }
    
    public function test_hai_nut_loc_nam_hoc_va_hoc_ky_thay_cho_bon_nut(): void
    {
        $oldYear = $this->yearOf('2025-2026', '2025-09-05', '2026-05-31', false);
        $old = $this->semesterOf($oldYear, 2, '2026-01-16', '2026-05-31');
        $this->enroll($this->student, $oldYear, '11A1', 11);
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31');

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'class="fdd-btn"'));
        $this->assertStringContainsString('Năm học:', $content);
        $this->assertStringContainsString('Học kỳ:', $content);
        $this->assertStringContainsString($this->url(['semester' => $old->id]), $content);
        $this->assertStringContainsString($this->url(['semester' => $second->id]), $content);
    }

    public function test_diem_nguyen_hien_mot_chu_so_thap_phan(): void
    {
        $this->fillMath($this->first);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('<td>8,0</td>', false)
            ->assertSee('<td>6,0</td>', false)
            ->assertDontSee('<td>8</td>', false);
    }

    public function test_diem_tam_tinh_hien_dau_sao_va_chu_an_cho_trinh_doc(): void
    {
        $this->score($this->first, ScoreType::Regular, 1, '8', ScoreStatus::Published);
        $this->score($this->first, ScoreType::Midterm, 1, '6', ScoreStatus::Published);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('class="sc-star"', false)
            ->assertSee('(tạm tính)')
            ->assertSee('Có môn tạm tính');
    }

    public function test_mon_duoi_muc_dat_co_huy_hieu_chu(): void
    {
        $this->fillMath($this->first);
        Score::query()->update(['value' => '4.00']);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Dưới 5,0');
    }

        public function test_moi_dong_mon_co_id_de_nhay_toi_tu_trang_phan_tich(): void
    {
        $this->fillMath($this->first);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('<tr id="mon-'.$this->math->id.'">', false);
    }
}