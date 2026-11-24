<?php

namespace Tests\Feature\Homework;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homework\HomeworkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Bài tập của lớp: chia sắp đến hạn / đã quá hạn, cờ hoàn thành, đúng lớp, đúng năm học.
 * Dùng thời điểm cố định 2026-11-24 10:00, không phụ thuộc ngày máy.
 */
class HomeworkServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private SchoolClass $class;

    private Student $student;

    private Subject $math;

    private Teacher $teacher;

    private Carbon $now;

    private HomeworkService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new HomeworkService();
        $this->now = Carbon::parse('2026-11-24 10:00:00');
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $this->class = $this->classNamed('12A1');
        $this->student = $this->studentIn($this->class, 'HS001');
        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);

        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $this->teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function classNamed(string $name): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'name' => $name,
            'grade_level' => 12,
        ]);
    }

    private function studentIn(?SchoolClass $class, string $code): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        if ($class !== null) {
            ClassStudent::create([
                'class_id' => $class->id,
                'student_id' => $student->id,
                'academic_year_id' => $this->year->id,
            ]);
        }

        return $student;
    }

    private function homework(string $title, string $dueAt, ?SchoolClass $class = null): Homework
    {
        return Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'title' => $title,
            'description' => 'Lam bai tap',
            'due_at' => $dueAt,
        ]);
    }

    private function complete(Homework $homework, ?Student $student = null): void
    {
        HomeworkStatus::forceCreate([
            'homework_id' => $homework->id,
            'student_id' => ($student ?? $this->student)->id,
            'completed_at' => '2026-11-20 08:00:00',
        ]);
    }

    /** @param list<\App\Services\Homework\HomeworkItem> $items */
    private function titles(array $items): array
    {
        return array_map(fn ($item): string => $item->title, $items);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_chia_sap_den_han_va_qua_han_dung_thu_tu(): void
    {
        $this->homework('A', '2026-11-27 17:00:00');
        $this->homework('B', '2026-11-25 08:00:00');
        $this->homework('C', '2026-11-20 08:00:00');
        $this->homework('D', '2026-11-10 08:00:00');

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['B', 'A'], $this->titles($result['upcoming']));
        $this->assertSame(['C', 'D'], $this->titles($result['overdue']));
    }

    public function test_bai_het_han_dung_luc_hien_tai_van_la_sap_den_han(): void
    {
        $this->homework('A', '2026-11-24 10:00:00');

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['A'], $this->titles($result['upcoming']));
        $this->assertSame([], $result['overdue']);
    }

    public function test_bai_sap_den_han_da_hoan_thanh_van_hien_kem_co(): void
    {
        $done = $this->homework('A', '2026-11-27 17:00:00');
        $this->homework('B', '2026-11-28 17:00:00');
        $this->complete($done);

        $upcoming = $this->service->forStudent($this->student, $this->now)['upcoming'];

        $this->assertSame(['A', 'B'], $this->titles($upcoming));
        $this->assertTrue($upcoming[0]->completed);
        $this->assertFalse($upcoming[1]->completed);
    }

    public function test_bai_qua_han_da_hoan_thanh_khong_hien(): void
    {
        $done = $this->homework('A', '2026-11-20 08:00:00');
        $this->homework('B', '2026-11-21 08:00:00');
        $this->complete($done);

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['B'], $this->titles($result['overdue']));
        $this->assertSame([], $result['upcoming']);
    }

    public function test_hoan_thanh_cua_hoc_sinh_khac_khong_anh_huong(): void
    {
        $other = $this->studentIn($this->class, 'HS002');
        $homework = $this->homework('A', '2026-11-20 08:00:00');
        $this->complete($homework, $other);

        $this->assertSame(['A'], $this->titles($this->service->forStudent($this->student, $this->now)['overdue']));
    }

    public function test_khong_lay_bai_tap_cua_lop_khac(): void
    {
        $this->homework('A', '2026-11-27 17:00:00', $this->classNamed('12A2'));

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame([], $result['upcoming']);
        $this->assertSame([], $result['overdue']);
    }

    public function test_hoc_sinh_chua_co_lop_hoac_ngoai_nam_hoc_thi_rong(): void
    {
        $this->homework('A', '2026-11-27 17:00:00');
        $stray = $this->studentIn(null, 'HS003');

        $expected = ['upcoming' => [], 'overdue' => []];

        $this->assertSame($expected, $this->service->forStudent($stray, $this->now));
        $this->assertSame($expected, $this->service->forStudent($this->student, Carbon::parse('2027-08-01')));
    }

    public function test_bai_tap_co_du_thong_tin(): void
    {
        $this->homework('Bai 1', '2026-11-27 17:00:00');

        $item = $this->service->forStudent($this->student, $this->now)['upcoming'][0];

        $this->assertSame('Bai 1', $item->title);
        $this->assertSame('Lam bai tap', $item->description);
        $this->assertSame('Mon TOAN', $item->subjectName);
        $this->assertSame('Giao vien GV001', $item->teacherName);
        $this->assertSame('2026-11-27 17:00:00', $item->dueAt->format('Y-m-d H:i:s'));
        $this->assertFalse($item->completed);
    }
}