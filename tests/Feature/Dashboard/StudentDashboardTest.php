<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ScoreSource;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Combination;
use App\Models\Goal;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Trang Tổng quan của học sinh qua HTTP thật, dùng số liệu thật (không còn dữ liệu mẫu).
 * Quyền xem đã có StudentAccessTest; ở đây kiểm nội dung và chọn kỳ.
 */
class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70;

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

        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
        $this->semester = $this->semesterNumber(1);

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
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => self::PERIODS]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function semesterNumber(int $number): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => $number,
            'start_date' => $number === 1 ? '2026-09-05' : '2027-01-25',
            'end_date' => $number === 1 ? '2027-01-15' : '2027-05-31',
        ]);
    }

    /** Toán (8, 7, 9 / GK 6 / CK 9) = 7.9. */
    private function fillMath(Semester $semester, ScoreStatus $status = ScoreStatus::Published): void
    {
        $cells = [
            [ScoreType::Regular, 1, '8'],
            [ScoreType::Regular, 2, '7'],
            [ScoreType::Regular, 3, '9'],
            [ScoreType::Midterm, 1, '6'],
            [ScoreType::Final, 1, '9'],
        ];

        foreach ($cells as [$type, $seq, $value]) {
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
    }

    /** Một tiết thứ Hai (tiết 1, 07:00-07:45) của lớp 12A2 trong học kỳ 1. */
    private function mondayLesson(): TimetableEntry
    {
        $teacherUser = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
        $room = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'A101']);
        $period = Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => 1,
            'start_time' => '07:00',
            'end_time' => '07:45',
        ]);

        return TimetableEntry::forceCreate([
            'school_id' => $this->school->id,
            'semester_id' => $this->semester->id,
            'class_id' => SchoolClass::query()->where('name', '12A2')->value('id'),
            'subject_id' => $this->math->id,
            'teacher_id' => $teacher->id,
            'room_id' => $room->id,
            'period_id' => $period->id,
            'day_of_week' => 1,
        ]);
    }

    private function url(array $query = []): string
    {
        return route('student.dashboard', ['student' => $this->student] + $query);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_hoc_sinh_thay_diem_that_va_khong_con_du_lieu_mau(): void
    {
        $this->fillMath($this->semester);

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()
            ->assertSee('7,9')
            ->assertSee('HS001 · 12A2')
            ->assertDontSee('Nguyễn Văn A');
        $this->assertSame('7.9', $response->viewData('d')['kpis'][0]['value']);
    }

    public function test_diem_nhap_chua_cong_bo_thi_khong_hien(): void
    {
        $this->fillMath($this->semester, ScoreStatus::Draft);

        $response = $this->actingAs($this->studentUser)->get($this->url());

        $response->assertOk()->assertSee('Chưa có dữ liệu');
        $this->assertFalse($response->viewData('d')['has_data']);
        $this->assertNull($response->viewData('d')['kpis'][0]['value']);
    }

    public function test_phu_huynh_thay_cung_so_lieu_cua_con(): void
    {
        $this->fillMath($this->semester);

        $response = $this->actingAs($this->guardianUser)->get($this->url());

        $response->assertOk()->assertSee('7,9');
        $this->assertSame('7.9', $response->viewData('d')['kpis'][0]['value']);
    }

    public function test_chon_ky_bang_tham_so_semester(): void
    {
        $this->travelTo('2027-02-01'); // đang trong học kỳ 2
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester);
        $this->fillMath($second);

        $default = $this->actingAs($this->studentUser)->get($this->url());
        $chosen = $this->actingAs($this->studentUser)->get($this->url(['semester' => $this->semester->id]));

        $this->assertSame($second->id, $default->viewData('d')['semester']['id']);
        $this->assertSame($this->semester->id, $chosen->viewData('d')['semester']['id']);
    }

    public function test_ky_khong_ton_tai_hoac_khong_hop_le_thi_dung_ky_mac_dinh(): void
    {
        $this->fillMath($this->semester);

        foreach (['999999', 'abc', '0'] as $bad) {
            $response = $this->actingAs($this->studentUser)->get($this->url(['semester' => $bad]));

            $response->assertOk();
            $this->assertSame($this->semester->id, $response->viewData('d')['semester']['id']);
        }
    }

    public function test_bo_loc_ky_la_lien_ket_toi_ky_co_diem(): void
    {
        $second = $this->semesterNumber(2);
        $this->fillMath($this->semester);
        $this->fillMath($second);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee($this->url(['semester' => $this->semester->id]), false)
            ->assertSee($this->url(['semester' => $second->id]), false);
    }

    public function test_khoi_can_quan_tam_hien_canh_bao_khi_diem_duoi_muc_dat(): void
    {
        $this->fillMath($this->semester);
        Score::query()->update(['value' => '4.00']);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Dưới mức đạt')
            ->assertSee('Mon TOAN: điểm trung bình 4,0 đang dưới mức đạt');
    }

    public function test_khoi_can_quan_tam_bao_nhe_nhang_khi_khong_co_mon_nao(): void
    {
        $this->fillMath($this->semester);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Chưa có môn nào cần quan tâm.');
    }

    public function test_khoi_muc_tieu_hien_tien_do_va_con_thieu(): void
    {
        $this->fillMath($this->semester); // 7.9
        Goal::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'semester_id' => $this->semester->id,
            'subject_id' => null,
            'target_value' => '8.00',
        ]);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('7,9 / 8,0')
            ->assertSee('Còn thiếu 0,1 điểm');
    }

    public function test_chua_dat_muc_tieu_va_chua_chon_to_hop_thi_bao_nhe_nhang(): void
    {
        $this->fillMath($this->semester);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Bạn chưa đặt mục tiêu cho học kỳ này.')
            ->assertSee('Bạn chưa chọn tổ hợp nào.');
    }

    public function test_khoi_to_hop_hien_tong_diem(): void
    {
        $this->fillMath($this->semester); // 7.9
        $combination = Combination::create(['code' => 'A01', 'name' => 'To hop thu']);
        $combination->subjects()->attach($this->math->id);
        StudentCombination::create([
            'student_id' => $this->student->id,
            'combination_id' => $combination->id,
            'score_source' => ScoreSource::Semester1,
            'academic_year_id' => null,
        ]);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('A01')
            ->assertSee('7,9 / 30,0');
    }

    public function test_khoi_lich_hoc_hom_nay_hien_tiet_va_nhan_nghi(): void
    {
        Carbon::setTestNow('2026-11-23 09:00:00'); // thứ Hai
        $entry = $this->mondayLesson();
        TimetableChange::forceCreate([
            'school_id' => $this->school->id,
            'timetable_entry_id' => $entry->id,
            'change_date' => '2026-11-23',
            'type' => 'cancelled',
            'note' => 'Giao vien om',
        ]);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Mon TOAN')
            ->assertSee('Tiết 1 · 07:00–07:45')
            ->assertSee('Phòng A101')
            ->assertSee('Nghỉ')
            ->assertSee('Giao vien om')
            ->assertSee(route('student.timetable', $this->student), false);
    }

    public function test_khong_co_tiet_hom_nay_thi_bao_nhe_nhang(): void
    {
        Carbon::setTestNow('2026-11-22 09:00:00'); // Chủ nhật
        $this->mondayLesson();

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Hôm nay không có tiết học.')
            ->assertDontSee('Tiết 1 · 07:00–07:45');
    }
}