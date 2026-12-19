<?php

namespace Tests\Feature\Attendance;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Báo phụ huynh khi con vắng không phép (điểm danh ngày). Hôm nay là thứ Sáu 18/12/2026. */
class AbsenceNotifierTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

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
        $semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien GV001',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);

        $period = Period::create(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $subject = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'M1', 'name' => 'Mon M1', 'type' => SubjectType::Scored]);
        TimetableEntry::create([
            'school_id' => $this->school->id, 'semester_id' => $semester->id, 'class_id' => $this->class->id,
            'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'period_id' => $period->id, 'day_of_week' => 5,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @return array{0: Student, 1: ?User} */
    private function student(string $code, bool $withGuardian = true): array
    {
        $guardian = $withGuardian ? User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]) : null;
        $student = Student::create([
            'school_id' => $this->school->id, 'parent_user_id' => $guardian?->id,
            'student_code' => $code, 'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        return [$student, $guardian];
    }

    private function save(array $entries): int
    {
        return $this->service->save($this->teacherUser, $this->class, Carbon::parse('2026-12-18'), $entries);
    }

    public function test_vang_khong_phep_thi_bao_phu_huynh_dung_em_do(): void
    {
        [$a, $guardianA] = $this->student('HS001');
        [$b, $guardianB] = $this->student('HS002');

        $this->save([$a->id => ['status' => 'unexcused'], $b->id => ['status' => 'excused']]);

        $this->assertSame(1, Announcement::query()->count());
        $this->assertSame(1, AnnouncementRecipient::query()->where('user_id', $guardianA->id)->count());
        $this->assertSame(0, AnnouncementRecipient::query()->where('user_id', $guardianB->id)->count());

        $announcement = Announcement::query()->sole();
        $this->assertStringContainsString('vắng không phép', $announcement->body);
        $this->assertStringContainsString('Hoc sinh HS001', $announcement->body);
        $this->assertStringContainsString('18/12/2026', $announcement->title);
    }

    public function test_luu_lai_cung_ket_qua_khong_bao_lan_hai(): void
    {
        [$a, $guardianA] = $this->student('HS001');

        $this->save([$a->id => ['status' => 'unexcused']]);
        $this->save([$a->id => ['status' => 'unexcused', 'note' => 'Bo sung ghi chu']]);

        $this->assertSame(1, AnnouncementRecipient::query()->where('user_id', $guardianA->id)->count());
    }

    public function test_hoc_sinh_chua_co_tai_khoan_phu_huynh_thi_bo_qua_va_van_luu(): void
    {
        [$a] = $this->student('HS001', false);

        $this->assertSame(1, $this->save([$a->id => ['status' => 'unexcused']]));
        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_chi_vang_co_phep_hoac_di_muon_thi_khong_bao(): void
    {
        [$a] = $this->student('HS001');
        [$b] = $this->student('HS002');

        $this->save([$a->id => ['status' => 'excused'], $b->id => ['status' => 'late']]);

        $this->assertSame(0, Announcement::query()->count());
    }
}
