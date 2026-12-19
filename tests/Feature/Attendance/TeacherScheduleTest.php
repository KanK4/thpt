<?php

namespace Tests\Feature\Attendance;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Trang Lịch dạy của giáo viên. Hôm nay là thứ Sáu 18/12/2026 (tuần 14/12 đến 19/12).
 * GV001 dạy Toán lớp 12A1: thứ Hai tiết 1; thứ Sáu tiết 1 và 2; thứ Bảy tiết 1. GV002 dạy Ngữ văn: thứ Ba tiết 3 và thứ Tư tiết 3.
 */
class TeacherScheduleTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $user1;

    private User $user2;

    private Teacher $teacher1;

    private Teacher $teacher2;

    private SchoolClass $class;

    private Subject $math;

    private TeachingAssignment $assignment;

    /** @var array<int, Period> */
    private array $periods = [];

    private TimetableEntry $friday2;

    private TimetableEntry $wednesday3;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->user1, $this->teacher1] = $this->teacher('GV001');
        [$this->user2, $this->teacher2] = $this->teacher('GV002');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A1', 'grade_level' => 12,
        ]);
        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Mon Toan', 'type' => SubjectType::Scored,
        ]);
        $literature = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'VAN', 'name' => 'Mon Ngu van', 'type' => SubjectType::Scored,
        ]);

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher1->id,
            'class_id' => $this->class->id, 'subject_id' => $this->math->id,
        ]);

        foreach ([1, 2, 3] as $number) {
            $this->periods[$number] = Period::create([
                'school_id' => $this->school->id, 'number' => $number,
                'start_time' => sprintf('%02d:00', 6 + $number), 'end_time' => sprintf('%02d:45', 6 + $number),
            ]);
        }

        $this->entry($this->math, $this->teacher1, 1, 1);
        $this->entry($this->math, $this->teacher1, 1, 5);
        $this->friday2 = $this->entry($this->math, $this->teacher1, 2, 5);
        $this->entry($this->math, $this->teacher1, 1, 6);
        $this->entry($literature, $this->teacher2, 3, 2);
        $this->wednesday3 = $this->entry($literature, $this->teacher2, 3, 3);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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

    private function entry(Subject $subject, Teacher $teacher, int $period, int $day): TimetableEntry
    {
        return TimetableEntry::create([
            'school_id' => $this->school->id, 'semester_id' => Semester::query()->value('id'), 'class_id' => $this->class->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'period_id' => $this->periods[$period]->id, 'day_of_week' => $day,
        ]);
    }

    private function link(string $date, int $period): string
    {
        // Blade đổi & thành &amp; trong href, nên so sánh bản đã mã hóa HTML.
        return e(route('teacher.subject.attendance', ['assignment' => $this->assignment, 'date' => $date, 'period' => $period]));
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get(route('teacher.schedule.index'))->assertRedirect(route('login'));
    }

    public function test_thay_tiet_cua_minh_va_khong_thay_tiet_cua_giao_vien_khac(): void
    {
        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index'))
            ->assertOk()
            ->assertSee('Lịch dạy')
            ->assertSee('Mon Toan')
            ->assertSee('Lớp 12A1')
            ->assertDontSee('Mon Ngu van');
    }

    public function test_giao_vien_khac_chi_thay_lich_cua_chinh_minh(): void
    {
        $this->actingAs($this->user2)
            ->get(route('teacher.schedule.index'))
            ->assertOk()
            ->assertSee('Mon Ngu van')
            ->assertDontSee('Mon Toan');
    }

    public function test_nut_diem_danh_dan_den_dung_tiet_va_ngay(): void
    {
        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index'))
            ->assertSee('Điểm danh tiết này')
            ->assertSee($this->link('2026-12-18', 1), false)
            ->assertSee($this->link('2026-12-14', 1), false)
            ->assertDontSee($this->link('2026-12-19', 1), false); // thứ Bảy 19/12 chưa tới
    }

    public function test_tiet_da_diem_danh_hien_nhan_da_diem_danh(): void
    {
        DB::table('period_attendance_sessions')->insert([
            'school_id' => $this->school->id, 'class_id' => $this->class->id, 'subject_id' => $this->math->id,
            'period_id' => $this->periods[1]->id, 'attendance_date' => '2026-12-18', 'recorded_by' => $this->user1->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->user1)->get(route('teacher.schedule.index'))->assertSee('Đã điểm danh');
    }

    public function test_tiet_nghi_va_tiet_giao_nguoi_khac_khong_co_nut_diem_danh(): void
    {
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday2->id,
            'change_date' => '2026-12-18', 'type' => 'cancelled',
        ]);

        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index'))
            ->assertSee('Tiết nghỉ')
            ->assertDontSee($this->link('2026-12-18', 2), false);

        TimetableChange::query()->delete();
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday2->id,
            'change_date' => '2026-12-18', 'type' => 'substitute', 'new_teacher_id' => $this->teacher2->id,
        ]);

        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index'))
            ->assertSee('Đã giao người khác dạy thay')
            ->assertDontSee($this->link('2026-12-18', 2), false);
    }

    public function test_tiet_day_thay_nguoi_khac_hien_trong_lich_nhung_khong_co_nut(): void
    {
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->wednesday3->id,
            'change_date' => '2026-12-16', 'type' => 'substitute', 'new_teacher_id' => $this->teacher1->id,
        ]);

        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index'))
            ->assertSee('Bạn dạy thay')
            ->assertSee('Mon Ngu van');
    }

    public function test_chon_tuan_khac_bang_ngay_va_ngay_sai_ve_tuan_hien_tai(): void
    {
        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index', ['date' => '2026-12-07']))
            ->assertOk()
            ->assertSee('07/12/2026')
            ->assertSee('Tuần trước');

        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index', ['date' => '2026-02-31']))
            ->assertOk()
            ->assertSee('14/12/2026');
    }

    public function test_tuan_ngoai_hoc_ky_bao_khong_co_tiet(): void
    {
        $this->actingAs($this->user1)
            ->get(route('teacher.schedule.index', ['date' => '2027-06-07']))
            ->assertOk()
            ->assertSee('Không có tiết dạy trong tuần này');
    }

    public function test_menu_co_muc_lich_day(): void
    {
        $this->actingAs($this->user1)
            ->get(route('teacher.scores.index'))
            ->assertOk()
            ->assertSee(route('teacher.schedule.index'), false);
    }
}
