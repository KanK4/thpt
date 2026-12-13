<?php

namespace Tests\Feature\Homework;

use App\Enums\HomeworkKind;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homework\HomeworkDay;
use App\Services\Homework\HomeworkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Lịch bài tập và kiểm tra của lớp: gom theo ngày, sắp tới / đã qua, thứ tự trong ngày, đúng lớp, đúng năm học.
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

    private function period(int $number, string $start, string $end): Period
    {
        return Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => $number,
            'start_time' => $start,
            'end_time' => $end,
        ]);
    }

    private function homework(
        string $title,
        string $date,
        ?SchoolClass $class = null,
        HomeworkKind $kind = HomeworkKind::Homework,
        ?Period $period = null,
    ): Homework {
        return Homework::forceCreate([
            'school_id' => $this->school->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'kind' => $kind,
            'period_id' => $period?->id,
            'title' => $title,
            'description' => 'Ghi chu',
            'due_at' => $date.' 00:00:00',
        ]);
    }

    /**
     * @param list<HomeworkDay> $days
     * @return list<string> "Y-m-d:tieu de,tieu de" cho từng ngày
     */
    private function summary(array $days): array
    {
        return array_map(
            fn (HomeworkDay $day): string => $day->date->format('Y-m-d').':'.implode(',', array_map(fn ($item): string => $item->title, $day->items)),
            $days,
        );
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_chia_sap_toi_va_da_qua_dung_thu_tu(): void
    {
        $this->homework('A', '2026-11-27');
        $this->homework('B', '2026-11-25');
        $this->homework('C', '2026-11-20');
        $this->homework('D', '2026-11-10');

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['2026-11-25:B', '2026-11-27:A'], $this->summary($result['upcoming']));
        $this->assertSame(['2026-11-20:C', '2026-11-10:D'], $this->summary($result['past']));
    }

    public function test_ngay_hom_nay_van_la_sap_toi(): void
    {
        $this->homework('A', '2026-11-24');
        $this->homework('B', '2026-11-23');

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['2026-11-24:A'], $this->summary($result['upcoming']));
        $this->assertSame(['2026-11-23:B'], $this->summary($result['past']));
    }

    public function test_cac_muc_cung_ngay_gom_chung_va_xep_theo_tiet_roi_den_muc_khong_tiet(): void
    {
        $p1 = $this->period(1, '07:00:00', '07:45:00');
        $p3 = $this->period(3, '09:00:00', '09:45:00');

        $this->homework('Khong tiet', '2026-11-27');
        $this->homework('Tiet 3', '2026-11-27', period: $p3);
        $this->homework('Tiet 1', '2026-11-27', period: $p1);

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame(['2026-11-27:Tiet 1,Tiet 3,Khong tiet'], $this->summary($result['upcoming']));
    }

    public function test_khong_lay_muc_cua_lop_khac(): void
    {
        $this->homework('A', '2026-11-27', $this->classNamed('12A2'));

        $result = $this->service->forStudent($this->student, $this->now);

        $this->assertSame([], $result['upcoming']);
        $this->assertSame([], $result['past']);
    }

    public function test_hoc_sinh_chua_co_lop_hoac_ngoai_nam_hoc_thi_rong(): void
    {
        $this->homework('A', '2026-11-27');
        $stray = $this->studentIn(null, 'HS003');

        $expected = ['upcoming' => [], 'past' => []];

        $this->assertSame($expected, $this->service->forStudent($stray, $this->now));
        $this->assertSame($expected, $this->service->forStudent($this->student, Carbon::parse('2027-08-01')));
    }

    public function test_muc_co_du_thong_tin_loai_va_tiet(): void
    {
        $period = $this->period(2, '07:50:00', '08:35:00');
        $this->homework('Kiem tra 15 phut', '2026-11-27', kind: HomeworkKind::Test, period: $period);

        $item = $this->service->forStudent($this->student, $this->now)['upcoming'][0]->items[0];

        $this->assertSame('Kiem tra 15 phut', $item->title);
        $this->assertSame(HomeworkKind::Test, $item->kind);
        $this->assertSame('Ghi chu', $item->description);
        $this->assertSame('Mon TOAN', $item->subjectName);
        $this->assertSame('Giao vien GV001', $item->teacherName);
        $this->assertSame('2026-11-27', $item->dueAt->toDateString());
        $this->assertSame(2, $item->periodNumber);
        $this->assertSame('07:50', $item->periodStart);
        $this->assertSame('08:35', $item->periodEnd);
    }

    public function test_muc_khong_co_tiet_thi_thong_tin_tiet_la_null(): void
    {
        $this->homework('A', '2026-11-27');

        $item = $this->service->forStudent($this->student, $this->now)['upcoming'][0]->items[0];

        $this->assertNull($item->periodNumber);
        $this->assertNull($item->periodStart);
        $this->assertNull($item->periodEnd);
    }
}