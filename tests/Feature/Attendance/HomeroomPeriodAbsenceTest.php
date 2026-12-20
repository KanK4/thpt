<?php

namespace Tests\Feature\Attendance;

use App\Enums\SubjectType;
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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Thẻ "Nghỉ nhiều" ở dashboard lớp chủ nhiệm, tính từ điểm danh theo tiết. Hôm nay là thứ Sáu 18/12/2026. */
class HomeroomPeriodAbsenceTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private SchoolClass $class;

    private Semester $semester;

    private Subject $math;

    private Student $a;

    private Student $b;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 08:00:00');

        $school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        $this->teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id]);
        $teacher = Teacher::create([
            'school_id' => $school->id, 'user_id' => $this->teacherUser->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien GV001',
        ]);

        $this->class = SchoolClass::forceCreate([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
        $this->math = Subject::forceCreate([
            'school_id' => $school->id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => SubjectType::Scored,
        ]);

        $this->a = $this->student('HS001');
        $this->b = $this->student('HS002');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function student(string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->class->school_id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
        ]);

        return $student;
    }

    private function absent(Student $student, int $periodNumber, string $status, string $date = '2026-12-16'): void
    {
        $period = Period::query()->where('school_id', $this->class->school_id)->where('number', $periodNumber)->first()
            ?? Period::create([
                'school_id' => $this->class->school_id, 'number' => $periodNumber,
                'start_time' => sprintf('%02d:00', 6 + $periodNumber), 'end_time' => sprintf('%02d:45', 6 + $periodNumber),
            ]);

        PeriodAttendance::query()->insert([
            'school_id' => $this->class->school_id, 'class_id' => $this->class->id, 'subject_id' => $this->math->id,
            'period_id' => $period->id, 'student_id' => $student->id, 'attendance_date' => $date,
            'status' => $status, 'note' => null, 'recorded_by' => $this->teacherUser->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function page(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->teacherUser)
            ->get(route('teacher.homeroom.show', ['schoolClass' => $this->class, 'semester' => $this->semester->id]));
    }

    /** Chỉ lấy khối "Nghỉ nhiều" (bảng điểm cả lớp ở cùng trang cũng liệt kê mọi học sinh). */
    private function absenceSection(\Illuminate\Testing\TestResponse $response): string
    {
        preg_match('/<section[^>]*aria-labelledby="h-abs".*?<\/section>/s', $response->getContent(), $match);

        return $match[0] ?? '';
    }

    public function test_em_vang_du_so_tiet_hien_trong_the_nghi_nhieu(): void
    {
        config(['attendance.frequent_absence_periods' => 3]);

        $this->absent($this->a, 1, 'excused');
        $this->absent($this->a, 2, 'unexcused');
        $this->absent($this->a, 3, 'unexcused');
        $this->absent($this->b, 1, 'unexcused');

        $response = $this->page()->assertOk()->assertSee('Nghỉ nhiều trong học kỳ');
        $section = $this->absenceSection($response);

        $this->assertStringContainsString('Hoc sinh HS001', $section);
        $this->assertStringNotContainsString('Hoc sinh HS002', $section);
        $this->assertStringContainsString('có phép 1, không phép 2', $section);
    }

    public function test_di_muon_khong_tinh_la_vang(): void
    {
        config(['attendance.frequent_absence_periods' => 2]);

        $this->absent($this->a, 1, 'late');
        $this->absent($this->a, 2, 'late');
        $this->absent($this->a, 3, 'late');

        $response = $this->page()
            ->assertOk()
            ->assertSee('Chưa có học sinh nào nghỉ nhiều trong học kỳ này.');

        $this->assertStringNotContainsString('Hoc sinh HS001', $this->absenceSection($response));
    }

    public function test_tiet_vang_ngoai_hoc_ky_khong_tinh(): void
    {
        config(['attendance.frequent_absence_periods' => 1]);

        $this->absent($this->a, 1, 'unexcused', '2026-08-20');

        $response = $this->page()->assertOk();

        $this->assertStringNotContainsString('Hoc sinh HS001', $this->absenceSection($response));
    }
}
