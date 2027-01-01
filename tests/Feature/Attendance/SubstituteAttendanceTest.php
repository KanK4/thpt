<?php

namespace Tests\Feature\Attendance;

use App\Enums\TimetableChangeType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\PeriodAttendance;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Giáo viên dạy thay điểm danh đúng tiết được giao. Hôm nay là thứ Sáu 18/12/2026.
 * Thầy chính dạy Toán 12A1 thứ Sáu tiết 1; thầy thay được giao dạy thay tiết đó.
 */
class SubstituteAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $owner;

    private User $substitute;

    private User $other;

    private Teacher $substituteTeacher;

    private TeachingAssignment $assignment;

    private TimetableEntry $entry;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->school = School::factory()->create();
        $id = $this->school->id;
        $year = AcademicYear::forceCreate(['school_id' => $id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $semester = Semester::forceCreate(['school_id' => $id, 'academic_year_id' => $year->id, 'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);

        [$this->owner, $ownerTeacher] = $this->teacher('GV001');
        [$this->substitute, $this->substituteTeacher] = $this->teacher('GV002');
        [$this->other] = $this->teacher('GV003');

        $class = SchoolClass::forceCreate(['school_id' => $id, 'academic_year_id' => $year->id, 'name' => '12A1', 'grade_level' => 12]);
        $math = Subject::forceCreate(['school_id' => $id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => 'score']);
        $this->assignment = TeachingAssignment::create(['school_id' => $id, 'teacher_id' => $ownerTeacher->id, 'class_id' => $class->id, 'subject_id' => $math->id]);
        $period = Period::create(['school_id' => $id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $this->entry = TimetableEntry::create(['school_id' => $id, 'semester_id' => $semester->id, 'class_id' => $class->id, 'subject_id' => $math->id, 'teacher_id' => $ownerTeacher->id, 'period_id' => $period->id, 'day_of_week' => 5]);

        $this->student = Student::create(['school_id' => $id, 'student_code' => 'HS1', 'full_name' => 'Hoc Sinh Mot', 'date_of_birth' => '2009-01-01', 'status' => 'active']);
        ClassStudent::create(['class_id' => $class->id, 'student_id' => $this->student->id, 'academic_year_id' => $year->id, 'joined_at' => '2026-09-05']);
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

        return [$user, Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => 'Giao vien '.$code])];
    }

    private function change(string $date = '2026-12-18', array $extra = []): TimetableChange
    {
        return TimetableChange::create($extra + [
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->entry->id, 'change_date' => $date,
            'type' => TimetableChangeType::Substitute, 'new_teacher_id' => $this->substituteTeacher->id,
            'created_by' => $this->owner->id,
        ]);
    }

    private function save(User $user, TimetableChange $change)
    {
        return $this->actingAs($user)->post(route('teacher.cover.attendance.store', $change), [
            'entries' => [$this->student->id => ['status' => 'late', 'note' => 'Tre xe']],
        ]);
    }

    public function test_giao_vien_day_thay_thay_nut_diem_danh_o_lich_va_tong_quan(): void
    {
        $url = route('teacher.cover.attendance', $this->change());

        $this->actingAs($this->substitute)->get(route('teacher.schedule.index'))->assertOk()->assertSee($url, false);
        $this->actingAs($this->substitute)->get(route('home'))->assertOk()->assertSee($url, false);
        $this->actingAs($this->owner)->get(route('teacher.schedule.index'))->assertDontSee($url, false);
    }

    public function test_giao_vien_day_thay_luu_duoc_va_thay_trang_thai_da_diem_danh(): void
    {
        $change = $this->change();

        $this->actingAs($this->substitute)->get(route('teacher.cover.attendance', $change))
            ->assertOk()->assertSee('Hoc Sinh Mot')->assertSee('Bạn dạy thay')
            ->assertSee(route('teacher.cover.attendance.store', $change), false);

        $this->save($this->substitute, $change)->assertRedirect(route('teacher.cover.attendance', $change));

        $mark = PeriodAttendance::query()->sole();
        $this->assertSame($this->student->id, (int) $mark->student_id);
        $this->assertSame($this->substitute->id, (int) $mark->recorded_by);
        $this->actingAs($this->substitute)->get(route('teacher.schedule.index'))->assertSee('Đã điểm danh');
    }

    public function test_giao_vien_chinh_va_nguoi_khac_khong_vao_duoc(): void
    {
        $change = $this->change();

        $this->actingAs($this->other)->get(route('teacher.cover.attendance', $change))->assertForbidden();
        $this->save($this->other, $change)->assertForbidden();
        $this->actingAs($this->owner)->get(route('teacher.cover.attendance', $change))->assertForbidden();
        $this->actingAs($this->owner)->post(route('teacher.subject.attendance.store', $this->assignment), ['date' => '2026-12-18', 'period' => 1])
            ->assertSessionHasErrors('period');
        $this->assertSame(0, PeriodAttendance::query()->count());
    }

    public function test_huy_day_thay_hoac_doi_sang_nghi_tiet_thi_mat_quyen(): void
    {
        $change = $this->change();
        $change->update(['type' => TimetableChangeType::Cancelled, 'new_teacher_id' => null]);
        $this->save($this->substitute, $change)->assertForbidden();

        $url = route('teacher.cover.attendance', $change);
        $change->delete();
        $this->actingAs($this->substitute)->get($url)->assertNotFound();
    }

    public function test_ngay_chua_toi_va_qua_han_khong_luu_duoc(): void
    {
        foreach (['2026-12-25', '2026-12-04'] as $date) {
            $change = $this->change($date);
            $this->save($this->substitute, $change)->assertSessionHasErrors('date');
        }

        $this->assertSame(0, PeriodAttendance::query()->count());
    }
}
