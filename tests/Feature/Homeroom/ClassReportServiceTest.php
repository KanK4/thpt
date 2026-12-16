<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AcademicRating;
use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\CommentResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Services\Homeroom\ClassReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ClassReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    /** @var list<Subject> */
    private array $subjects = [];

    private Subject $pe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);

        foreach (range(1, 6) as $i) {
            $this->subjects[] = $this->subject("M{$i}", SubjectType::Scored);
        }
        $this->pe = $this->subject('GDTC', SubjectType::Commented);
    }

    private function subject(string $code, SubjectType $type): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id, 'code' => $code, 'name' => "Mon {$code}", 'type' => $type,
        ]);
        SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => 12, 'periods_per_year' => 70]);

        return $subject;
    }

    /** Học sinh trong lớp, mỗi môn tính điểm có một điểm giữa kỳ bằng $value (null = chưa có điểm). */
    private function student(string $code, ?string $value, ScoreStatus $status = ScoreStatus::Published): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create([
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
        ]);

        if ($value !== null) {
            foreach ($this->subjects as $subject) {
                Score::create([
                    'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
                    'semester_id' => $this->semester->id, 'type' => ScoreType::Midterm, 'seq' => 1,
                    'value' => $value, 'score_date' => '2026-10-01', 'status' => $status,
                ]);
            }
        }

        return $student;
    }

    public function test_phan_bo_va_diem_trung_binh_lop(): void
    {
        $this->student('HS001', '8');
        $this->student('HS002', '4');
        $this->student('HS003', null);

        $result = (new ClassReportService())->build($this->class, $this->semester);
        $rows = $result['rows'];
        $summary = $result['summary'];

        $this->assertSame(['HS001', 'HS002', 'HS003'], array_map(fn ($row) => $row['student']->student_code, $rows));
        $this->assertSame(AcademicRating::Tot, $rows[0]['rating']);
        $this->assertSame(AcademicRating::ChuaDat, $rows[1]['rating']);
        $this->assertNull($rows[2]['rating']);
        $this->assertSame(6, $rows[1]['below_pass']);

        $this->assertSame(3, $summary['student_count']);
        $this->assertSame(2, $summary['rated_count']);
        $this->assertSame(1, $summary['without_scores']);
        $this->assertSame('6.0', $summary['class_average']);
        $this->assertSame(1, $summary['below_pass_students']);
        $this->assertSame(['tot' => 1, 'kha' => 0, 'dat' => 0, 'chua_dat' => 1], $summary['distribution']);
    }

    public function test_diem_nhap_khong_duoc_tinh(): void
    {
        $this->student('HS001', '8', ScoreStatus::Draft);

        $summary = (new ClassReportService())->build($this->class, $this->semester)['summary'];

        $this->assertSame(1, $summary['without_scores']);
        $this->assertNull($summary['class_average']);
    }

    public function test_mon_nhan_xet_chua_dat_da_cong_bo_ha_mot_bac(): void
    {
        $student = $this->student('HS001', '8');
        CommentResult::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $this->pe->id,
            'semester_id' => $this->semester->id, 'result' => CommentOutcome::Fail, 'status' => ScoreStatus::Published,
        ]);

        $rows = (new ClassReportService())->build($this->class, $this->semester)['rows'];

        $this->assertSame(AcademicRating::Kha, $rows[0]['rating']);
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_bi_tu_choi(): void
    {
        $oldYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $foreign = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $oldYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);

        $this->expectException(InvalidArgumentException::class);

        (new ClassReportService())->build($this->class, $foreign);
    }
}