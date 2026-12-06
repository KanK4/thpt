<?php

namespace Tests\Feature\Dashboard;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
- Trang Thời khóa biểu theo tuần qua HTTP thật: quyền xem, nội dung tuần, trạng thái tiết, chọn tuần, menu.
- Dùng tuần cố định có thứ Hai 2026-11-23 (không phụ thuộc ngày máy).
 */
class StudentTimetableTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-11-23';

    private School $school;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private TimetableEntry $entry;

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
        $semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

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

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);
        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $year->id,
        ]);

        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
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

        $this->entry = TimetableEntry::forceCreate([
            'school_id' => $this->school->id,
            'semester_id' => $semester->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'room_id' => $room->id,
            'period_id' => $period->id,
            'day_of_week' => 1,
        ]);
    }

    private function url(array $query = []): string
    {
        return route('student.timetable', ['student' => $this->student] + $query);
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_thoi_khoa_bieu(): void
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

    public function test_hoc_sinh_thay_tiet_hoc_trong_tuan_duoc_chon(): void
    {
        $response = $this->actingAs($this->studentUser)->get($this->url(['date' => '2026-11-26'])); // thứ Năm cùng tuần

        $response->assertOk()
            ->assertViewIs('student.timetable')
            ->assertSee('Mon TOAN')
            ->assertSee('Tiết 1')
            ->assertSee('07:00–07:45')
            ->assertSee('Giao vien GV001')
            ->assertSee('Phòng A101');
        $this->assertSame(self::MONDAY, $response->viewData('monday')->toDateString());
        $this->assertCount(6, $response->viewData('days'));
    }

    public function test_phu_huynh_thay_cung_thoi_khoa_bieu_cua_con(): void
    {
        $this->actingAs($this->guardianUser)
            ->get($this->url(['date' => self::MONDAY]))
            ->assertOk()
            ->assertSee('Mon TOAN');
    }

    public function test_tuan_ngoai_hoc_ky_thi_bao_khong_co_tiet_hoc(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url(['date' => '2027-03-01']))
            ->assertOk()
            ->assertDontSee('Mon TOAN')
            ->assertSee('Không có tiết học.');
    }

    public function test_tiet_bi_huy_hien_chu_nghi_va_ghi_chu(): void
    {
        TimetableChange::forceCreate([
            'school_id' => $this->school->id,
            'timetable_entry_id' => $this->entry->id,
            'change_date' => self::MONDAY,
            'type' => 'cancelled',
            'note' => 'Giao vien om',
        ]);

        $this->actingAs($this->studentUser)
            ->get($this->url(['date' => self::MONDAY]))
            ->assertOk()
            ->assertSee('Nghỉ')
            ->assertSee('Giao vien om');
    }

    public function test_ngay_sai_thi_dung_tuan_hien_tai(): void
    {
        foreach (['abc', '2026-13-45', '2026-02-30', ''] as $bad) {
            $response = $this->actingAs($this->studentUser)->get($this->url(['date' => $bad]));

            $response->assertOk();
            $this->assertSame(1, $response->viewData('monday')->dayOfWeekIso);
            $this->assertTrue($response->viewData('isCurrentWeek'));
        }
    }

    public function test_lien_ket_tuan_truoc_va_tuan_sau(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url(['date' => self::MONDAY]))
            ->assertOk()
            ->assertSee($this->url(['date' => '2026-11-16']), false)
            ->assertSee($this->url(['date' => '2026-11-30']), false);
    }

    public function test_menu_thoi_khoa_bieu_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    public function test_co_o_chon_ngay_hien_dung_ngay_dang_xem(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url(['date' => '2026-11-26']))
            ->assertOk()
            ->assertSee('type="date"', false)
            ->assertSee('name="date"', false)
            ->assertSee('value="2026-11-26"', false);
    }

    public function test_ngay_khong_co_tiet_hien_o_trong_co_chu_an_cho_trinh_doc(): void
    {
        $content = $this->actingAs($this->studentUser)
            ->get($this->url(['date' => self::MONDAY]))
            ->assertOk()
            ->assertSee('scope="row"', false)
            ->getContent();

        $this->assertStringContainsString('<span class="sr">Không có tiết</span>', $content);
    }
    
        public function test_huy_hieu_cho_biet_dang_xem_tuan_nao(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-11-24 10:00:00');

        $this->actingAs($this->studentUser)->get($this->url(['date' => self::MONDAY]))->assertOk()->assertSee('Tuần này');
        $this->actingAs($this->studentUser)->get($this->url(['date' => '2026-11-16']))->assertOk()->assertSee('Tuần trước');
        $this->actingAs($this->studentUser)->get($this->url(['date' => '2026-11-30']))->assertOk()->assertSee('Tuần sau');
        $this->actingAs($this->studentUser)->get($this->url(['date' => '2026-11-02']))->assertOk()->assertSee('3 tuần trước');

        \Illuminate\Support\Carbon::setTestNow();
    }
}