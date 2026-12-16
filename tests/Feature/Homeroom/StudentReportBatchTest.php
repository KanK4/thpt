<?php

namespace Tests\Feature\Homeroom;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentReportBatchTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private Subject $math;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => '12A1',
            'grade_level' => 12,
        ]);
        $this->math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
        SubjectLevel::create(['subject_id' => $this->math->id, 'grade_level' => 12, 'periods_per_year' => 70]);
    }

    private function student(string $code, ?string $midterm, ScoreStatus $status = ScoreStatus::Published): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $this->class->id,
            'student_id' => $student->id,
            'academic_year_id' => $this->class->academic_year_id,
        ]);

        if ($midterm !== null) {
            Score::create([
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'subject_id' => $this->math->id,
                'semester_id' => $this->semester->id,
                'type' => ScoreType::Midterm,
                'seq' => 1,
                'value' => $midterm,
                'score_date' => '2026-10-01',
                'status' => $status,
            ]);
        }

        return $student;
    }

    public function test_moi_hoc_sinh_nhan_dung_diem_cua_minh(): void
    {
        $a = $this->student('HS001', '8');
        $b = $this->student('HS002', '4');
        $none = $this->student('HS003', null);

        $reports = (new StudentReportService())->reportsForMany([$a, $b, $none]);

        $this->assertSame('8.0', $reports[$a->id][0]->overall);
        $this->assertSame('4.0', $reports[$b->id][0]->overall);
        $this->assertSame([], $reports[$none->id]);
    }

    public function test_diem_nhap_khong_duoc_tinh(): void
    {
        $student = $this->student('HS001', '8', ScoreStatus::Draft);

        $this->assertSame([], (new StudentReportService())->reports($student));
    }

    public function test_so_truy_van_khong_tang_theo_si_so(): void
    {
        $students = [$this->student('HS001', '8')];

        $count = function (array $list): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            (new StudentReportService())->reportsForMany($list);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $one = $count($students);
        $students[] = $this->student('HS002', '6');
        $students[] = $this->student('HS003', '5');

        $this->assertSame($one, $count($students));
    }
}
