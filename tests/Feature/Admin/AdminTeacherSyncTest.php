<?php

namespace Tests\Feature\Admin;

use App\Enums\HomeworkKind;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\Period;
use App\Models\PeriodAttendance;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Homeroom\AttendanceService;
use App\Services\Scores\ScorePublishService;
use App\Services\Teaching\TeacherScheduleService;
use App\Services\Timetable\TimetableAdminService;
use App\Services\Timetable\TimetableConflictException;
use App\Services\Timetable\TimetableCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Thay đổi của admin phải hiện đúng ở phía giáo viên. */
class AdminTeacherSyncTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private User $admin;
    private AcademicYear $year;
    private Semester $semester;
    private SchoolClass $a;
    private SchoolClass $b;
    private Subject $math;
    private Teacher $old;
    private Teacher $new;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-23 08:00:00'); // thứ Hai
        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        $this->year = AcademicYear::forceCreate(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $this->semester = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);
        $this->old = $this->teacher('GV001');
        $this->new = $this->teacher('GV002');
        $this->a = $this->schoolClass('12A1', $this->old);
        $this->b = $this->schoolClass('12A2', $this->new);
        $this->math = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => SubjectType::Scored]);
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 105]);
        $this->student = Student::forceCreate(['school_id' => $this->school->id, 'student_code' => 'HS001', 'full_name' => 'Hoc sinh 1', 'date_of_birth' => '2009-01-01']);
        ClassStudent::forceCreate(['class_id' => $this->a->id, 'student_id' => $this->student->id, 'academic_year_id' => $this->year->id]);
    }

    private function teacher(string $code): Teacher
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        return Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => "Giao vien {$code}"]);
    }

    private function schoolClass(string $name, Teacher $homeroom): SchoolClass
    {
        return SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => $name, 'grade_level' => 12, 'homeroom_teacher_id' => $homeroom->id]);
    }

    private function assignment(Teacher $teacher): TeachingAssignment
    {
        return TeachingAssignment::create(['school_id' => $this->school->id, 'teacher_id' => $teacher->id, 'class_id' => $this->a->id, 'subject_id' => $this->math->id]);
    }

    private function score(ScoreType $type, int $seq): Score
    {
        return Score::create(['school_id' => $this->school->id, 'student_id' => $this->student->id, 'subject_id' => $this->math->id,
            'semester_id' => $this->semester->id, 'type' => $type, 'seq' => $seq, 'value' => '8.00', 'score_date' => '2026-11-01',
            'status' => ScoreStatus::Draft, 'entered_by' => $this->old->user_id]);
    }

    public function test_chuyen_lop_thi_don_cho_va_buoi_vang_di_theo(): void
    {
        $leave = LeaveRequest::create(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'student_id' => $this->student->id,
            'from_date' => '2026-11-24', 'to_date' => '2026-11-24', 'reason' => 'Om', 'status' => 'pending', 'requested_by' => $this->admin->id]);
        Attendance::forceCreate(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'student_id' => $this->student->id,
            'attendance_date' => '2026-11-16', 'status' => 'unexcused', 'recorded_by' => $this->old->user_id]);

        $this->actingAs($this->admin)->post(route('admin.classes.transfer', $this->a->id), ['students' => [$this->student->id], 'to' => $this->b->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($this->b->id, (int) $leave->refresh()->class_id);
        $this->assertSame(1, (new AttendanceService())->absenceCounts($this->b, $this->semester)[$this->student->id]['unexcused']);

        // Lớp mới lưu lại đúng ngày cũ không bị lỗi trùng dữ liệu.
        TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->b->id,
            'subject_id' => $this->math->id, 'teacher_id' => $this->new->id, 'day_of_week' => 1,
            'period_id' => Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45'])->id]);
        (new AttendanceService())->save($this->new->user, $this->b, today()->subWeek(), [$this->student->id => ['status' => 'late']]);
        $this->assertSame(1, Attendance::query()->where('student_id', $this->student->id)->count());
    }

    public function test_doi_phong_hien_o_lich_day_va_trong_thong_bao(): void
    {
        $this->assignment($this->old);
        $period = Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $room = Room::create(['school_id' => $this->school->id, 'name' => 'B202']);
        $entry = TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->a->id,
            'subject_id' => $this->math->id, 'teacher_id' => $this->old->id, 'period_id' => $period->id, 'day_of_week' => 1]);

        $this->actingAs($this->admin)->post(route('admin.changes.store'), ['date' => '2026-11-23', 'entry' => $entry->id, 'type' => 'room_changed', 'room' => $room->id])
            ->assertSessionHasNoErrors();

        $cell = (new TeacherScheduleService())->week($this->old, today())['cells'][0][1][0];
        $this->assertSame('Phòng B202', $cell['room']);
        $this->assertTrue($cell['room_changed']);
        $this->assertNotNull($cell['assignment_id']);
        $this->assertDatabaseHas('announcements', ['body' => 'Lớp 12A1, tiết 1 ngày 23/11/2026: đổi phòng, học tại phòng B202.']);
        $this->actingAs($this->old->user)->get(route('teacher.schedule.index'))->assertSee('Phòng B202')->assertSee('Đổi phòng');
        $this->actingAs($this->old->user)->get(route('home'))->assertOk()->assertSee('Phòng B202');
    }

    public function test_doi_giao_vien_thi_quyen_bao_lich_chuyen_theo(): void
    {
        $this->assignment($this->old);
        $homework = Homework::forceCreate(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'subject_id' => $this->math->id,
            'teacher_id' => $this->old->id, 'kind' => HomeworkKind::Homework, 'title' => 'Bai cu', 'due_at' => '2026-11-30']);

        $this->actingAs($this->admin)->post(route('admin.classes.assignments', $this->a->id), ['teachers' => [$this->math->id => $this->new->id]])
            ->assertSessionHasNoErrors();

        $this->assertFalse($this->old->user->can('delete', $homework));
        $this->assertTrue($this->new->user->can('update', $homework));
        $this->actingAs($this->new->user)->get(route('teacher.homework.index'))->assertSee('Bai cu');
        $this->actingAs($this->old->user)->get(route('teacher.homework.index'))->assertDontSee('Bai cu');
    }

    public function test_hoc_sinh_da_nghi_thi_diem_nhap_khong_duoc_cong_bo(): void
    {
        $assignment = $this->assignment($this->old);
        $score = $this->score(ScoreType::Regular, 1);
        ClassStudent::query()->where('student_id', $this->student->id)->update(['left_at' => today()]);

        $this->assertSame(0, (new ScorePublishService())->publishBatch($this->old->user, $assignment, $this->semester));
        $this->assertSame(ScoreStatus::Draft, $score->refresh()->status);
    }

    public function test_khong_giam_so_tiet_lam_mat_cot_diem(): void
    {
        $this->score(ScoreType::Regular, 4);
        $update = fn (?int $periods) => $this->actingAs($this->admin)->post(route('admin.catalog.subjects.update', $this->math),
            ['name' => 'Toan', 'type' => SubjectType::Scored->value, 'levels' => [12 => $periods]]);

        $update(35)->assertSessionHasErrors('levels.12');
        $update(null)->assertSessionHasErrors('levels.12');
        $this->assertDatabaseHas('subject_levels', ['subject_id' => $this->math->id, 'periods_per_year' => 105]);
        $update(140)->assertSessionHasNoErrors();
    }

    public function test_giao_vien_bi_khoa_khong_duoc_giao_day_thay_hay_phan_cong(): void
    {
        $this->new->user->forceFill(['is_active' => false])->save();
        $period = Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $entry = TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->a->id,
            'subject_id' => $this->math->id, 'teacher_id' => $this->old->id, 'period_id' => $period->id, 'day_of_week' => 1]);

        $this->actingAs($this->admin)->get(route('admin.changes.index', ['ngay' => '2026-11-23', 'lop' => $this->a->id]))
            ->assertViewHas('teachers', fn ($list) => ! $list->contains('id', $this->new->id));
        $this->actingAs($this->admin)->post(route('admin.changes.store'), ['date' => '2026-11-23', 'entry' => $entry->id, 'type' => 'substitute', 'teacher' => $this->new->id])
            ->assertSessionHasErrors('teacher');
        $this->actingAs($this->admin)->post(route('admin.classes.assignments', $this->a->id), ['teachers' => [$this->math->id => $this->new->id]])
            ->assertSessionHasErrors('teachers');
    }

    public function test_trang_chuyen_can_hien_diem_danh_theo_tiet(): void
    {
        $period = Period::forceCreate(['school_id' => $this->school->id, 'number' => 2, 'start_time' => '07:50', 'end_time' => '08:35']);
        PeriodAttendance::create(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'subject_id' => $this->math->id, 'period_id' => $period->id,
            'student_id' => $this->student->id, 'attendance_date' => '2026-11-23', 'status' => 'unexcused', 'recorded_by' => $this->old->user_id]);

        $this->actingAs($this->admin)->get(route('admin.attendance.index', ['ngay' => '2026-11-23']))
            ->assertOk()->assertSee('Tiết 2 · Toan')->assertSee('Hoc sinh 1');
    }

    public function test_them_va_sua_mon_day_cua_giao_vien(): void
    {
        $this->actingAs($this->admin)->post(route('admin.teachers.store'), ['teachers' => [['teacher_code' => '900', 'full_name' => 'Nguyen Moi', 'subject_id' => $this->math->id]]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teachers', ['teacher_code' => '900', 'subject_id' => $this->math->id]);

        $this->actingAs($this->admin)->post(route('admin.teachers.update', $this->old), ['full_name' => 'Giao vien GV001', 'subject_id' => $this->math->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->math->id, (int) $this->old->refresh()->subject_id);
        $this->actingAs($this->admin)->get(route('admin.teachers.edit', $this->old))->assertOk()->assertSee('Môn dạy');
        $this->actingAs($this->admin)->get(route('admin.classes.index'))->assertViewHas('taught', fn ($t) => in_array($this->math->id, $t->get($this->old->id, [])));
    }

    public function test_phu_huynh_khong_nhan_tin_cho_giao_vien_bi_khoa(): void
    {
        $parent = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
        $this->student->forceFill(['parent_user_id' => $parent->id])->save();
        $this->assignment($this->new);
        $this->new->user->forceFill(['is_active' => false])->save();

        $this->actingAs($parent)->get(route('student.messages', $this->student))
            ->assertOk()->assertViewHas('teachers', fn ($list) => array_keys($list) === [$this->old->id]);
    }

    /** @return array{0: Period, 1: TimetableEntry} tiết Toán thứ Hai của lớp 12A1 */
    private function slot(): array
    {
        $this->assignment($this->old);
        $period = Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);

        return [$period, TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->a->id,
            'subject_id' => $this->math->id, 'teacher_id' => $this->old->id, 'period_id' => $period->id, 'day_of_week' => 1])];
    }

    private function change(TimetableEntry $entry, string $type, array $extra = []): void
    {
        $this->actingAs($this->admin)->post(route('admin.changes.store'), ['date' => '2026-11-30', 'entry' => $entry->id, 'type' => $type] + $extra)
            ->assertSessionHasNoErrors();
    }

    private function literature(): TeachingAssignment
    {
        $subject = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'VAN', 'name' => 'Van', 'type' => SubjectType::Scored]);

        return TeachingAssignment::create(['school_id' => $this->school->id, 'teacher_id' => $this->teacher('GV003')->id, 'class_id' => $this->a->id, 'subject_id' => $subject->id]);
    }

    public function test_doi_mon_hoac_bo_tiet_thi_huy_day_thay_va_bao(): void
    {
        [$period, $entry] = $this->slot();
        $this->change($entry, 'substitute', ['teacher' => $this->new->id]);

        app(TimetableAdminService::class)->setSlot($this->admin, $this->school, $this->semester, $this->a, 1, $period, $this->literature(), null);

        $this->assertDatabaseCount('timetable_changes', 0);
        $this->assertDatabaseHas('announcements', ['body' => 'Lớp 12A1, tiết 1 ngày 30/11/2026: đã hủy thay đổi đã báo trước đó vì thời khóa biểu vừa được xếp lại.']);
    }

    public function test_khong_xoa_duoc_phong_dang_doi_toi(): void
    {
        [, $entry] = $this->slot();
        $room = Room::create(['school_id' => $this->school->id, 'name' => 'B202']);
        $this->change($entry, 'room_changed', ['room' => $room->id]);

        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.destroy', $room))->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_doi_chu_nhiem_thi_bao_don_dang_cho(): void
    {
        LeaveRequest::create(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'student_id' => $this->student->id,
            'from_date' => '2026-11-24', 'to_date' => '2026-11-24', 'reason' => 'Om', 'status' => 'pending', 'requested_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('admin.classes.homeroom', $this->a->id), ['teacher_id' => $this->teacher('GV003')->id]);

        $this->assertDatabaseHas('announcements', ['title' => 'Đơn xin nghỉ chờ duyệt, lớp 12A1']);
    }

    public function test_khoa_giao_vien_thi_canh_bao_viec_con_giao(): void
    {
        [, $entry] = $this->slot();
        $this->change($entry, 'substitute', ['teacher' => $this->new->id]);

        $this->actingAs($this->admin)->post(route('admin.teachers.toggle', $this->new))->assertSessionHasErrors('duties');
        $this->actingAs($this->admin)->get(route('admin.changes.index'))->assertSee('Đã bị khóa, cần chọn người khác');
    }

    public function test_xep_lai_lich_goc_khong_duoc_trung_voi_day_thay(): void
    {
        [$period, $entry] = $this->slot();
        $this->change($entry, 'substitute', ['teacher' => $this->new->id]);
        $other = TeachingAssignment::create(['school_id' => $this->school->id, 'teacher_id' => $this->new->id, 'class_id' => $this->b->id, 'subject_id' => $this->math->id]);

        $this->expectException(TimetableConflictException::class);
        app(TimetableAdminService::class)->setSlot($this->admin, $this->school, $this->semester, $this->b, 1, $period, $other, null);
    }

    public function test_nhap_file_giu_day_thay_cua_tiet_khong_doi(): void
    {
        [$period, $entry] = $this->slot();
        $this->change($entry, 'substitute', ['teacher' => $this->new->id]);
        $row = ['line' => 2, 'class_id' => $this->a->id, 'day' => 1, 'period_id' => $period->id, 'subject_id' => $this->math->id, 'teacher_id' => $this->old->id, 'room_id' => null];

        app(TimetableCsvImporter::class)->apply($this->admin, $this->school, $this->semester, [$row]);
        $this->assertDatabaseCount('timetable_changes', 1);

        app(TimetableCsvImporter::class)->apply($this->admin, $this->school, $this->semester, [['day' => 2] + $row]);
        $this->assertDatabaseCount('timetable_changes', 0);
    }
}
