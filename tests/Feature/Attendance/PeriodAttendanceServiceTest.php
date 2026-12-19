<?php

namespace Tests\Feature\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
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
use App\Services\Attendance\PeriodAttendanceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Điểm danh theo tiết của giáo viên bộ môn. Hôm nay là thứ Sáu 18/12/2026.
 * GV001 dạy Toán lớp 12A1: thứ Hai, thứ Tư tiết 1; thứ Sáu tiết 1 và 2. GV002 dạy Văn thứ Sáu tiết 3.
 */
class PeriodAttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    private User $teacherUser;

    private Teacher $teacher;

    private TeachingAssignment $assignment;

    private TimetableEntry $friday1;

    private PeriodAttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->service = new PeriodAttendanceService();
        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        [, $teacher2] = $this->teacher('GV002');

        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);

        $this->math = $this->subject('TOAN');
        $literature = $this->subject('VAN');

        $this->assignment = TeachingAssignment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'class_id' => $this->class->id, 'subject_id' => $this->math->id,
        ]);

        $periods = [];
        foreach ([1, 2, 3] as $number) {
            $periods[$number] = Period::create([
                'school_id' => $this->school->id, 'number' => $number,
                'start_time' => sprintf('%02d:00', 6 + $number), 'end_time' => sprintf('%02d:45', 6 + $number),
            ]);
        }

        $this->entry($this->math, $this->teacher, $periods[1], 1);
        $this->entry($this->math, $this->teacher, $periods[1], 3);
        $this->friday1 = $this->entry($this->math, $this->teacher, $periods[1], 5);
        $this->entry($this->math, $this->teacher, $periods[2], 5);
        $this->entry($literature, $teacher2, $periods[3], 5);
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

    private function subject(string $code): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => $code, 'name' => "Mon {$code}", 'type' => SubjectType::Scored,
        ]);
    }

    private function entry(Subject $subject, Teacher $teacher, Period $period, int $dayOfWeek): TimetableEntry
    {
        return TimetableEntry::create([
            'school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->class->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => $dayOfWeek,
        ]);
    }

    private function student(string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        return $student;
    }

    private function day(string $date): Carbon
    {
        return Carbon::parse($date);
    }

    private function save(array $entries, string $date = '2026-12-18', int $period = 1): int
    {
        return $this->service->save($this->teacherUser, $this->assignment, $this->day($date), $period, $entries);
    }

    /** @param callable(): mixed $call */
    private function assertRejected(callable $call, string $key): void
    {
        try {
            $call();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());

            return;
        }

        $this->fail('Phải bị từ chối.');
    }

    public function test_liet_ke_dung_cac_tiet_cua_minh_trong_ngay(): void
    {
        $friday = $this->service->lessons($this->assignment, $this->day('2026-12-18'));

        $this->assertSame([1, 2], array_map(fn (array $l): int => (int) $l['period']->number, $friday));
        $this->assertSame(PeriodAttendanceService::NORMAL, $friday[0]['status']);
        $this->assertFalse($friday[0]['recorded']);

        $this->assertCount(1, $this->service->lessons($this->assignment, $this->day('2026-12-16')));
        $this->assertSame([], $this->service->lessons($this->assignment, $this->day('2026-12-17')));
        $this->assertSame([], $this->service->lessons($this->assignment, $this->day('2026-12-20')));
    }

    public function test_chi_luu_em_vang_hoac_muon_va_danh_dau_tiet_da_diem_danh(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $saved = $this->save([
            $a->id => ['status' => 'excused', 'note' => ' Om '],
            $b->id => ['status' => 'late'],
        ]);

        $this->assertSame(2, $saved);
        $this->assertSame(2, PeriodAttendance::query()->count());

        $lessons = $this->service->lessons($this->assignment, $this->day('2026-12-18'));
        $this->assertTrue($lessons[0]['recorded']);
        $this->assertFalse($lessons[1]['recorded']);

        $sheet = $this->service->sheet($this->assignment, $this->day('2026-12-18'), 1);

        $this->assertTrue($sheet['recorded']);
        $this->assertCount(3, $sheet['rows']);
        $this->assertSame(AttendanceStatus::Excused, $sheet['rows'][0]['status']);
        $this->assertSame('Om', $sheet['rows'][0]['note']);
        $this->assertSame(AttendanceStatus::Late, $sheet['rows'][1]['status']);
        $this->assertNull($sheet['rows'][2]['status']);

        $other = $this->service->sheet($this->assignment, $this->day('2026-12-18'), 2);
        $this->assertFalse($other['recorded']);
        $this->assertNull($other['rows'][0]['status']);
    }

    public function test_ca_lop_co_mat_van_tinh_la_da_diem_danh(): void
    {
        $this->student('HS001');

        $this->assertSame(0, $this->save([]));
        $this->assertTrue($this->service->lessons($this->assignment, $this->day('2026-12-18'))[0]['recorded']);
    }

    public function test_luu_lai_thay_the_ket_qua_cu_va_khong_nhan_doi_dong(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->save([$a->id => ['status' => 'unexcused']]);
        $this->save([$b->id => ['status' => 'late']]);

        $this->assertSame([$b->id], PeriodAttendance::query()->pluck('student_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame(1, DB::table('period_attendance_sessions')->count());
    }

    public function test_tiet_khong_co_trong_lich_cua_minh_bi_tu_choi(): void
    {
        $this->student('HS001');

        // Thứ Sáu không có tiết 3 của Toán (tiết 3 là của GV002), thứ Năm và Chủ nhật không có tiết nào.
        $this->assertRejected(fn () => $this->save([], '2026-12-18', 3), 'period');
        $this->assertRejected(fn () => $this->save([], '2026-12-17', 1), 'period');
        $this->assertRejected(fn () => $this->save([], '2026-12-13', 1), 'period');

        $this->assertSame(0, DB::table('period_attendance_sessions')->count());
    }

    public function test_ngay_tuong_lai_va_ngay_qua_han_bi_tu_choi_con_trong_han_thi_duoc(): void
    {
        $a = $this->student('HS001');

        $this->assertRejected(fn () => $this->save([], '2026-12-21'), 'date');
        $this->assertRejected(fn () => $this->save([], '2026-12-09'), 'date');

        $this->assertSame(1, $this->save([$a->id => ['status' => 'late']], '2026-12-16'));
        $this->assertSame(0, $this->save([], '2026-12-11'));
    }

    public function test_tiet_bi_huy_hoac_co_nguoi_day_thay_thi_khong_diem_danh_duoc(): void
    {
        $this->student('HS001');
        [, $other] = $this->teacher('GV009');

        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday1->id,
            'change_date' => '2026-12-18', 'type' => 'cancelled',
        ]);

        $this->assertSame(PeriodAttendanceService::CANCELLED, $this->service->lessons($this->assignment, $this->day('2026-12-18'))[0]['status']);
        $this->assertRejected(fn () => $this->save([]), 'period');

        TimetableChange::query()->delete();
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday1->id,
            'change_date' => '2026-12-18', 'type' => 'substitute', 'new_teacher_id' => $other->id,
        ]);

        $this->assertSame(PeriodAttendanceService::SUBSTITUTED, $this->service->lessons($this->assignment, $this->day('2026-12-18'))[0]['status']);
        $this->assertRejected(fn () => $this->save([]), 'period');

        // Đổi phòng thì vẫn điểm danh được; thay đổi của ngày khác không ảnh hưởng.
        TimetableChange::query()->delete();
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday1->id,
            'change_date' => '2026-12-18', 'type' => 'room_changed',
        ]);
        TimetableChange::forceCreate([
            'school_id' => $this->school->id, 'timetable_entry_id' => $this->friday1->id,
            'change_date' => '2026-12-11', 'type' => 'cancelled',
        ]);

        $this->assertSame(0, $this->save([]));
    }

    public function test_hoc_sinh_ngoai_lop_trang_thai_la_va_ghi_chu_qua_dai_bi_tu_choi(): void
    {
        $a = $this->student('HS001');

        $this->assertRejected(fn () => $this->save([999999 => ['status' => 'late']]), 'attendance');
        $this->assertRejected(fn () => $this->save([$a->id => ['status' => 'present']]), 'attendance');
        $this->assertRejected(fn () => $this->save([$a->id => ['status' => 'late', 'note' => str_repeat('a', 256)]]), 'attendance');

        $this->assertSame(0, PeriodAttendance::query()->count());
        $this->assertSame(0, DB::table('period_attendance_sessions')->count());
    }

    public function test_hoc_sinh_da_roi_lop_khong_duoc_diem_danh(): void
    {
        $a = $this->student('HS001');
        ClassStudent::query()->where('student_id', $a->id)->update(['left_at' => '2026-10-01']);

        $this->assertRejected(fn () => $this->save([$a->id => ['status' => 'late']]), 'attendance');
    }

    public function test_giao_vien_khong_duoc_phan_cong_khong_duoc_luu(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV003');

        $this->expectException(AuthorizationException::class);

        $this->service->save($other, $this->assignment, $this->day('2026-12-18'), 1, []);
    }

    public function test_dem_so_tiet_vang_theo_hoc_ky_gom_moi_mon_va_moi_tiet(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $this->save([$a->id => ['status' => 'excused'], $b->id => ['status' => 'late']], '2026-12-16');
        $this->save([$a->id => ['status' => 'unexcused']], '2026-12-18', 1);
        $this->save([$a->id => ['status' => 'unexcused']], '2026-12-18', 2);

        $counts = $this->service->absenceCounts($this->class, $this->semester);

        $this->assertSame(['excused' => 1, 'unexcused' => 2, 'late' => 0], $counts[$a->id]);
        $this->assertSame(['excused' => 0, 'unexcused' => 0, 'late' => 1], $counts[$b->id]);
        $this->assertCount(3, $counts);
    }

    public function test_ghi_nhat_ky_hoat_dong(): void
    {
        $a = $this->student('HS001');

        $this->save([$a->id => ['status' => 'unexcused']], '2026-12-18', 2);

        $log = ActivityLog::query()->where('action', PeriodAttendanceService::ACTION)->sole();

        $this->assertSame($this->teacherUser->id, $log->user_id);
        $this->assertSame('2026-12-18', $log->details['date']);
        $this->assertSame(2, $log->details['period']);
        $this->assertSame('Mon TOAN', $log->details['subject']);
        $this->assertSame(1, $log->details['unexcused']);
        $this->assertSame(0, $log->details['late']);
    }
}
