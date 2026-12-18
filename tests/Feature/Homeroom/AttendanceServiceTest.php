<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AttendanceStatus;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Homeroom\AttendanceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Điểm danh theo ngày: hôm nay là thứ Sáu 18/12/2026; lớp có tiết thứ Hai, thứ Tư, thứ Sáu.
 */
class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private User $teacherUser;

    private AttendanceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $this->service = new AttendanceService();
        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);

        $period = Period::create(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => 'M1', 'name' => 'Mon M1', 'type' => SubjectType::Scored,
        ]);

        foreach ([1, 3, 5] as $dayOfWeek) {
            TimetableEntry::create([
                'school_id' => $this->school->id, 'semester_id' => $this->semester->id, 'class_id' => $this->class->id,
                'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => $dayOfWeek,
            ]);
        }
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

    public function test_chi_luu_em_vang_hoac_muon_va_danh_dau_ngay_da_diem_danh(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $saved = $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-18'), [
            $a->id => ['status' => 'excused', 'note' => ' Om '],
            $b->id => ['status' => 'late'],
        ]);

        $this->assertSame(2, $saved);
        $this->assertSame(2, Attendance::query()->count());
        $this->assertTrue($this->service->isRecorded($this->class, $this->day('2026-12-18')));
        $this->assertFalse($this->service->isRecorded($this->class, $this->day('2026-12-16')));

        $sheet = $this->service->sheet($this->class, $this->day('2026-12-18'));

        $this->assertTrue($sheet['recorded']);
        $this->assertCount(3, $sheet['rows']);
        $this->assertSame(AttendanceStatus::Excused, $sheet['rows'][0]['status']);
        $this->assertSame('Om', $sheet['rows'][0]['note']);
        $this->assertSame(AttendanceStatus::Late, $sheet['rows'][1]['status']);
        $this->assertNull($sheet['rows'][2]['status']);
    }

    public function test_ca_lop_co_mat_van_tinh_la_da_diem_danh(): void
    {
        $this->student('HS001');

        $this->assertSame(0, $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-18'), []));

        $summary = $this->service->summary($this->class, $this->day('2026-12-18'));

        $this->assertTrue($summary['recorded']);
        $this->assertSame(100, $summary['rate']);
    }

    public function test_luu_lai_thay_the_ket_qua_cu_va_khong_nhan_doi_dong(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $date = $this->day('2026-12-18');

        $this->service->save($this->teacherUser, $this->class, $date, [$a->id => ['status' => 'unexcused']]);
        $this->service->save($this->teacherUser, $this->class, $date, [$b->id => ['status' => 'late']]);

        $this->assertSame([$b->id], Attendance::query()->pluck('student_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame(1, DB::table('attendance_days')->count());
    }

    public function test_ngay_khong_co_tiet_hoac_chu_nhat_bi_tu_choi(): void
    {
        $this->student('HS001');

        // Thứ Năm 17/12 lớp không có tiết, Chủ nhật 20/12 không bao giờ có.
        foreach (['2026-12-17', '2026-12-20'] as $date) {
            $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $this->day($date), []), 'date');
        }

        $this->assertSame(0, DB::table('attendance_days')->count());
    }

    public function test_ngay_tuong_lai_va_ngay_qua_han_bi_tu_choi_con_trong_han_thi_duoc(): void
    {
        $a = $this->student('HS001');

        // Thứ Hai 21/12 chưa tới; thứ Tư 09/12 cách 9 ngày, quá hạn 7 ngày.
        foreach (['2026-12-21', '2026-12-09'] as $date) {
            $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $this->day($date), []), 'date');
        }

        // Thứ Tư 16/12 được; thứ Sáu 11/12 đúng mốc 7 ngày nên vẫn được.
        $this->assertSame(1, $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-16'), [$a->id => ['status' => 'late']]));
        $this->assertSame(0, $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-11'), []));
    }

    public function test_hoc_sinh_ngoai_lop_trang_thai_la_va_ghi_chu_qua_dai_bi_tu_choi(): void
    {
        $a = $this->student('HS001');
        $date = $this->day('2026-12-18');

        $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $date, [999999 => ['status' => 'late']]), 'attendance');
        $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $date, [$a->id => ['status' => 'present']]), 'attendance');
        $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $date, [$a->id => ['status' => 'late', 'note' => str_repeat('a', 256)]]), 'attendance');

        $this->assertSame(0, Attendance::query()->count());
        $this->assertFalse($this->service->isRecorded($this->class, $date));
    }

    public function test_hoc_sinh_da_roi_lop_khong_duoc_diem_danh(): void
    {
        $a = $this->student('HS001');
        ClassStudent::query()->where('student_id', $a->id)->update(['left_at' => '2026-10-01']);

        $this->assertRejected(fn () => $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-18'), [$a->id => ['status' => 'late']]), 'attendance');
    }

    public function test_giao_vien_khac_khong_duoc_luu(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);

        $this->service->save($other, $this->class, $this->day('2026-12-18'), []);
    }

    public function test_thong_ke_ngay_chua_diem_danh_va_da_diem_danh(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $c = $this->student('HS003');
        $this->student('HS004');
        $date = $this->day('2026-12-18');

        $before = $this->service->summary($this->class, $date);
        $this->assertTrue($before['lesson_day']);
        $this->assertFalse($before['recorded']);
        $this->assertNull($before['rate']);
        $this->assertSame(4, $before['total']);

        $this->service->save($this->teacherUser, $this->class, $date, [
            $a->id => ['status' => 'excused'],
            $b->id => ['status' => 'late'],
            $c->id => ['status' => 'unexcused'],
        ]);

        $after = $this->service->summary($this->class, $date);

        $this->assertSame(2, $after['absent']);
        $this->assertSame(1, $after['late']);
        $this->assertSame(2, $after['present']);
        $this->assertSame(50, $after['rate']);
        $this->assertCount(3, $after['list']);
        $this->assertSame('HS001', $after['list'][0]['student']->student_code);
        $this->assertSame(AttendanceStatus::Late, $after['list'][2]['status']);
        $this->assertFalse($this->service->summary($this->class, $this->day('2026-12-20'))['lesson_day']);
    }

    public function test_dem_so_buoi_vang_theo_hoc_ky(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-16'), [
            $a->id => ['status' => 'excused'], $b->id => ['status' => 'late'],
        ]);
        $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-18'), [
            $a->id => ['status' => 'unexcused'],
        ]);

        $counts = $this->service->absenceCounts($this->class, $this->semester);

        $this->assertSame(['excused' => 1, 'unexcused' => 1, 'late' => 0], $counts[$a->id]);
        $this->assertSame(['excused' => 0, 'unexcused' => 0, 'late' => 1], $counts[$b->id]);
        $this->assertCount(3, $counts);
    }

    public function test_ghi_nhat_ky_hoat_dong(): void
    {
        $a = $this->student('HS001');

        $this->service->save($this->teacherUser, $this->class, $this->day('2026-12-18'), [$a->id => ['status' => 'unexcused']]);

        $log = ActivityLog::query()->where('action', AttendanceService::ACTION)->sole();

        $this->assertSame($this->teacherUser->id, $log->user_id);
        $this->assertSame('2026-12-18', $log->details['date']);
        $this->assertSame(1, $log->details['unexcused']);
        $this->assertSame(0, $log->details['excused']);
    }
}
