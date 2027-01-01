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
use App\Models\Announcement;
use App\Models\TimetableChange;
use App\Services\Homework\HomeworkNoticeService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Thay đổi của admin phải hiện đúng ở phía giáo viên. */
class AdminTeacherGapTest extends TestCase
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

    private function lesson(Semester $semester, SchoolClass $class, Period $period): void
    {
        TimetableEntry::forceCreate(['school_id' => $this->school->id, 'semester_id' => $semester->id, 'class_id' => $class->id, 'subject_id' => $this->math->id, 'teacher_id' => $this->old->id, 'period_id' => $period->id, 'day_of_week' => 1]);
    }

    private function period(): Period
    {
        return Period::create(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
    }

    private function assign(): void
    {
        TeachingAssignment::forceCreate(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'subject_id' => $this->math->id, 'teacher_id' => $this->old->id]);
    }

    public function test_sao_chep_trung_giao_vien_bao_loi_khong_sap_trang(): void
    {
        $second = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 2, 'start_date' => '2027-01-18', 'end_date' => '2027-05-31']);
        $period = $this->period();
        $this->lesson($this->semester, $this->a, $period);
        $this->lesson($second, $this->b, $period);

        $this->actingAs($this->admin)->post(route('admin.timetable.classes.copy'), ['scope' => 'all', 'from' => $this->semester->id, 'to' => $second->id])
            ->assertRedirect()->assertSessionHasErrors('copy');

        $this->assertSame(1, TimetableEntry::where('semester_id', $second->id)->count());
    }

    public function test_khong_xoa_duoc_mon_dang_phan_cong(): void
    {
        $this->assign();

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.destroy', $this->math->id))->assertSessionHasErrors('delete');

        $this->assertSame(1, TeachingAssignment::count());
        $this->assertSame(1, Subject::count());
    }

    public function test_khong_doi_loai_mon_da_co_diem(): void
    {
        Score::forceCreate(['school_id' => $this->school->id, 'student_id' => $this->student->id, 'subject_id' => $this->math->id, 'semester_id' => $this->semester->id, 'type' => ScoreType::Regular, 'seq' => 1, 'value' => 8, 'score_date' => '2026-11-01', 'status' => ScoreStatus::Published]);

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.update', $this->math->id), ['name' => 'Toan', 'type' => SubjectType::Commented->value, 'is_elective' => 0, 'levels' => [10 => null, 11 => null, 12 => 105]])
            ->assertSessionHasErrors('type');

        $this->assertSame(SubjectType::Scored, $this->math->fresh()->type);
    }

    public function test_cho_nghi_hoc_thi_huy_don_dang_cho(): void
    {
        LeaveRequest::forceCreate(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'student_id' => $this->student->id, 'from_date' => '2026-11-24', 'to_date' => '2026-11-24', 'reason' => 'x', 'status' => 'pending', 'requested_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('admin.students.manage.withdraw', $this->student->id), ['status' => 'dropped']);

        $this->assertSame('cancelled', LeaveRequest::first()->status->value);
    }

    public function test_nhap_tkb_bao_loi_giao_vien_bi_khoa(): void
    {
        $this->period();
        $this->assign();
        $this->old->user->forceFill(['is_active' => false])->save();

        $result = app(TimetableCsvImporter::class)->preview("lop,thu,tiet,mon,ma_gv,phong\n12A1,2,1,TOAN,GV001,", $this->school, $this->semester);

        $this->assertStringContainsString('tạm khóa', $result['errors'][0]['message']);
    }

    public function test_xep_tay_khong_nhan_giao_vien_bi_khoa(): void
    {
        $period = $this->period();
        $this->assign();
        $this->old->user->forceFill(['is_active' => false])->save();

        $this->expectException(TimetableConflictException::class);

        app(TimetableAdminService::class)->setSlot($this->admin, $this->school, $this->semester, $this->a, 1, $period, TeachingAssignment::first(), null);
    }

    public function test_tot_nghiep_thi_huy_don_dang_cho(): void
    {
        LeaveRequest::forceCreate(['school_id' => $this->school->id, 'class_id' => $this->a->id, 'student_id' => $this->student->id, 'from_date' => '2026-11-24', 'to_date' => '2026-11-24', 'reason' => 'x', 'status' => 'pending', 'requested_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('admin.promotion.store'), ['from' => $this->a->id, 'to' => 'tot-nghiep', 'students' => [$this->student->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame('cancelled', LeaveRequest::first()->status->value);
    }

    public function test_doi_phan_cong_thi_huy_day_thay_da_bao(): void
    {
        $this->travelTo('2027-01-01');
        $period = $this->period();
        $this->assign();
        $this->lesson($this->semester, $this->a, $period);
        TimetableChange::forceCreate(['school_id' => $this->school->id, 'timetable_entry_id' => TimetableEntry::first()->id, 'change_date' => '2027-01-04', 'type' => 'substitute', 'new_teacher_id' => $this->new->id, 'created_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('admin.classes.assignments', $this->a->id), ['teachers' => [$this->math->id => $this->new->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, TimetableChange::count());
        $this->assertSame($this->new->id, TimetableEntry::first()->teacher_id);
        $this->assertSame(1, Announcement::count());
    }

    public function test_sang_nam_moi_thi_khong_sua_xoa_duoc_bao_lich_nam_cu(): void
    {
        $this->assign();
        $homework = app(HomeworkNoticeService::class)->create($this->old->user, TeachingAssignment::first(), HomeworkKind::cases()[0], 'Bai tap nam cu', Carbon::parse('2026-11-24'), null, null);
        $this->year->forceFill(['is_current' => false])->save();

        $this->actingAs($this->old->user)->get(route('teacher.homework.index'))->assertOk()->assertDontSee('Bai tap nam cu');
        $this->actingAs($this->old->user)->get(route('teacher.homework.edit', $homework))->assertForbidden();
        $this->actingAs($this->old->user)->delete(route('teacher.homework.destroy', $homework))->assertForbidden();

        $this->assertSame(1, Homework::count());
    }
}
