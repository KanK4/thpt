<?php

namespace Tests\Feature\Ai;

use App\Enums\AnnouncementType;
use App\Enums\HomeworkKind;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\StudentAiContext;
use App\Services\Announcements\AnnouncementService;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Phần mở rộng của ngữ cảnh AI (nhóm 2): bài tập, thông báo, các mục rỗng, không lộ tên giáo viên.
 */
class StudentAiContextFullTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Student $student;

    private StudentAiContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = new StudentAiContext(new DashboardService(new StudentReportService()));
        $this->school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A9',
            'grade_level' => 12,
        ]);

        $user = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_code' => 'HS555',
            'full_name' => 'Le Rieng Tu',
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create(['class_id' => $class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id]);

        $math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);

        $teacherUser = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacherUser->id,
            'teacher_code' => 'GV777',
            'full_name' => 'Giao vien Bi Mat',
        ]);

        Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => $class->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacher->id,
            'kind' => HomeworkKind::Test,
            'period_id' => null,
            'title' => 'Kiem tra 15 phut chuong 2',
            'description' => 'Mang may tinh',
            'due_at' => '2026-11-27 00:00:00',
        ]);

        (new AnnouncementService())->createForUsers(
            $this->school->id,
            null,
            AnnouncementType::General,
            'Nghi hoc thu Sau',
            'Truong cho nghi ngay 27.',
            null,
            [$user->id],
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_co_lich_bai_tap_va_thong_bao(): void
    {
        $text = $this->context->build($this->student, Carbon::parse('2026-11-24 10:00:00'));

        $this->assertStringContainsString('Lịch bài tập và kiểm tra:', $text);
        $this->assertStringContainsString('27/11/2026', $text);
        $this->assertStringContainsString('Kiem tra 15 phut chuong 2', $text);
        $this->assertStringContainsString('Ghi chú: Mang may tinh', $text);
        $this->assertStringContainsString('Thông báo gần đây:', $text);
        $this->assertStringContainsString('Nghi hoc thu Sau (chưa đọc): Truong cho nghi ngay 27.', $text);
    }

        public function test_co_muc_lich_hoc_ngay_mai_kem_thu_va_ngay(): void
    {
        $text = $this->context->build($this->student, Carbon::parse('2026-11-24 10:00:00')); // thứ Ba

        $this->assertStringContainsString('Lịch học ngày mai (Thứ Tư 25/11/2026):', $text);
    }

    public function test_khong_lo_ten_ma_lop_va_ten_giao_vien(): void
    {
        $text = $this->context->build($this->student, Carbon::parse('2026-11-24 10:00:00'));

        foreach (['Le Rieng Tu', 'HS555', '12A9', 'Giao vien Bi Mat', 'GV777'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_chua_co_diem_va_muc_tieu_thi_co_cau_nhac_nhe_va_co_tuan_tkb(): void
    {
        $text = $this->context->build($this->student, Carbon::parse('2026-11-24 10:00:00'));

        $this->assertStringContainsString('Bảng điểm chi tiết các học kỳ (điểm đã công bố):', $text);
        $this->assertStringContainsString('- Chưa có điểm nào được công bố.', $text);
        $this->assertStringContainsString('- Học sinh chưa đặt mục tiêu nào.', $text);
        $this->assertStringContainsString('* Tuần này (23/11–28/11)', $text);
        $this->assertStringContainsString('* Tuần sau (30/11–05/12)', $text);
    }
}