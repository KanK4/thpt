<?php

namespace Tests\Feature\Attendance;

use App\Services\Announcements\ClassRecipients;
use App\Services\Attendance\AbsenceNotifier;
use App\Models\TimetableEntry;
use App\Models\Subject;
use App\Models\Semester;
use App\Models\Period;
use App\Models\Announcement;
use App\Enums\LeaveStatus;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\LeaveRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đơn xin nghỉ: phụ huynh gửi và rút, GVCN duyệt, người khác bị chặn. */
class CrossRoleNoticeTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;

    private User $guardian;

    private User $teacherUser;

    private Student $student;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-01 08:00');
        $school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $school->id]);
        $this->guardian = User::factory()->passwordChanged()->guardian()->create(['school_id' => $school->id]);
        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id]);
        $teacher = Teacher::forceCreate([
            'school_id' => $school->id, 'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien',
        ]);
        $this->student = Student::create([
            'school_id' => $school->id, 'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardian->id, 'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001', 'date_of_birth' => '2009-01-01',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'name' => '12A2', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
        ClassStudent::create(['class_id' => $this->class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id]);
    }

    private function send(array $data = [])
    {
        return $this->actingAs($this->guardian)->post(route('student.leave.store', $this->student), $data + [
            'from_date' => '2026-12-02', 'to_date' => '2026-12-03', 'reason' => 'Ve que',
        ]);
    }

    public function test_don_da_duyet_thi_khong_bao_vang_khong_phep(): void
    {
        $this->send();
        LeaveRequest::query()->update(['status' => 'approved']);
        $before = Announcement::query()->count();

        $count = (new AbsenceNotifier())->notify($this->class, $this->teacherUser, now()->parse('2026-12-02'), [$this->student->id], 'tiết 1');

        $this->assertSame(0, $count);
        $this->assertSame($before, Announcement::query()->count());
    }

    public function test_lay_dung_nguoi_nhan_cua_lop(): void
    {
        $this->assertEqualsCanonicalizing([$this->studentUser->id, $this->guardian->id], ClassRecipients::ids($this->class->id));
    }

    public function test_giao_vien_thay_so_don_cho_va_nut_duyet(): void
    {
        $this->send();

        $this->actingAs($this->teacherUser)->get(route('notifications.index'))
            ->assertOk()->assertSee('Đơn xin nghỉ chờ duyệt')->assertSee('Đi tới duyệt đơn');
    }

    public function test_admin_cho_nghi_tiet_thi_lop_va_giao_vien_nhan_thong_bao(): void
    {
        $school = $this->class->school_id;
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $school]);
        $semester = Semester::forceCreate(['school_id' => $school, 'academic_year_id' => $this->class->academic_year_id,
            'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);
        $subject = Subject::forceCreate(['school_id' => $school, 'code' => 'TOAN', 'name' => 'Toan']);
        $period = Period::create(['school_id' => $school, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $entry = TimetableEntry::forceCreate(['school_id' => $school, 'semester_id' => $semester->id, 'class_id' => $this->class->id,
            'subject_id' => $subject->id, 'teacher_id' => $this->class->homeroom_teacher_id, 'period_id' => $period->id, 'day_of_week' => 3]);

        $this->actingAs($admin)->post(route('admin.changes.store'), ['date' => '2026-12-02', 'entry' => $entry->id, 'type' => 'cancelled'])
            ->assertSessionHasNoErrors();

        $notice = Announcement::query()->latest('id')->firstOrFail();
        $this->assertSame('Đổi lịch học ngày 02/12', $notice->title);
        $this->assertSame(3, $notice->recipients()->count());

        // Hủy thay đổi cũng báo lại.
        $change = \App\Models\TimetableChange::query()->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.changes.destroy', $change->id))->assertSessionHasNoErrors();
        $this->assertSame(2, Announcement::query()->count());

        // Giáo viên bộ môn thấy đơn đã duyệt được chọn sẵn.
        $this->travelTo('2026-12-02 08:00');
        $assignment = \App\Models\TeachingAssignment::create(['school_id' => $school, 'teacher_id' => $this->class->homeroom_teacher_id,
            'class_id' => $this->class->id, 'subject_id' => $subject->id]);
        LeaveRequest::forceCreate(['school_id' => $school, 'class_id' => $this->class->id, 'student_id' => $this->student->id,
            'requested_by' => $this->guardian->id, 'from_date' => '2026-12-02', 'to_date' => '2026-12-02', 'reason' => 'Om', 'status' => 'approved']);
        $this->actingAs($this->teacherUser)->get(route('teacher.subject.attendance', ['assignment' => $assignment, 'date' => '2026-12-02', 'period' => 1]))
            ->assertOk()->assertSee('Có đơn xin nghỉ đã duyệt');
    }
}
