<?php

namespace Tests\Feature\Timetable;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Timetable\TimetableLesson;
use App\Services\Timetable\TimetableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Lịch học một ngày: đúng lớp, đúng thứ, đúng học kỳ, áp hủy tiết, dạy thay, đổi phòng.
 */
class TimetableServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private SchoolClass $class;

    private Student $student;

    private Subject $math;

    private Teacher $teacher;

    private Room $room;

    private Carbon $monday;

    private TimetableService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TimetableService();
        $this->monday = Carbon::parse('2026-11-23'); // thứ Hai
        $this->school = School::factory()->create();

        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'start_date' => '2026-09-05',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'number' => 1,
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
        ]);

        $this->class = $this->classNamed('12A1');
        $this->student = $this->studentIn($this->class, 'HS001');
        $this->math = $this->subject('TOAN');
        $this->teacher = $this->teacher('GV001');
        $this->room = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'A101']);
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

    private function subject(string $code): Subject
    {
        return Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);
    }

    private function teacher(string $code): Teacher
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);

        return Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);
    }

    private function period(int $number): Period
    {
        return Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => $number,
            'start_time' => sprintf('%02d:00', 6 + $number),
            'end_time' => sprintf('%02d:45', 6 + $number),
        ]);
    }

    private function entry(int $periodNumber, int $day = 1, ?SchoolClass $class = null, ?Teacher $teacher = null, ?Room $room = null): TimetableEntry
    {
        return TimetableEntry::forceCreate([
            'school_id' => $this->school->id,
            'semester_id' => $this->semester->id,
            'class_id' => ($class ?? $this->class)->id,
            'subject_id' => $this->math->id,
            'teacher_id' => ($teacher ?? $this->teacher)->id,
            'room_id' => ($room ?? $this->room)->id,
            'period_id' => $this->period($periodNumber)->id,
            'day_of_week' => $day,
        ]);
    }

    private function change(TimetableEntry $entry, string $type, array $extra = []): void
    {
        TimetableChange::forceCreate([
            'school_id' => $this->school->id,
            'timetable_entry_id' => $entry->id,
            'change_date' => $this->monday->toDateString(),
            'type' => $type,
        ] + $extra);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_tiet_hoc_trong_ngay_co_du_thong_tin(): void
    {
        $this->entry(1);

        $lessons = $this->service->forDay($this->student, $this->monday);

        $this->assertCount(1, $lessons);
        $this->assertSame(1, $lessons[0]->periodNumber);
        $this->assertSame('07:00', $lessons[0]->startTime);
        $this->assertSame('07:45', $lessons[0]->endTime);
        $this->assertSame('Mon TOAN', $lessons[0]->subjectName);
        $this->assertSame('Giao vien GV001', $lessons[0]->teacherName);
        $this->assertSame('A101', $lessons[0]->roomName);
        $this->assertSame(TimetableLesson::NORMAL, $lessons[0]->status);
        $this->assertNull($lessons[0]->statusLabel());
    }

    public function test_xep_theo_so_tiet_va_chi_lay_dung_thu(): void
    {
        $this->entry(3, 1, null, $this->teacher('GV002'), Room::forceCreate(['school_id' => $this->school->id, 'name' => 'A102']));
        $this->entry(1);
        $this->entry(2, 2, null, $this->teacher('GV003')); // thứ Ba: không hiện

        $lessons = $this->service->forDay($this->student, $this->monday);

        $this->assertSame([1, 3], array_map(fn (TimetableLesson $l): int => $l->periodNumber, $lessons));
    }

    public function test_khong_lay_tiet_cua_lop_khac(): void
    {
        $this->entry(1, 1, $this->classNamed('12A2'), $this->teacher('GV002'), Room::forceCreate(['school_id' => $this->school->id, 'name' => 'A102']));

        $this->assertSame([], $this->service->forDay($this->student, $this->monday));
    }

    public function test_hoc_sinh_chua_co_lop_hoac_ngoai_hoc_ky_thi_rong(): void
    {
        $this->entry(1);
        $stray = $this->studentIn(null, 'HS002');

        $this->assertSame([], $this->service->forDay($stray, $this->monday));
        $this->assertSame([], $this->service->forDay($this->student, Carbon::parse('2027-03-01'))); // chưa có học kỳ 2
    }

    public function test_tiet_bi_huy_duoc_danh_dau_nghi(): void
    {
        $this->change($this->entry(1), 'cancelled', ['note' => 'Giao vien om']);

        $lesson = $this->service->forDay($this->student, $this->monday)[0];

        $this->assertSame(TimetableLesson::CANCELLED, $lesson->status);
        $this->assertSame('Nghỉ', $lesson->statusLabel());
        $this->assertSame('Giao vien om', $lesson->note);
    }

    public function test_day_thay_doi_ten_giao_vien(): void
    {
        $substitute = $this->teacher('GV009');
        $this->change($this->entry(1), 'substitute', ['new_teacher_id' => $substitute->id]);

        $lesson = $this->service->forDay($this->student, $this->monday)[0];

        $this->assertSame(TimetableLesson::SUBSTITUTE, $lesson->status);
        $this->assertSame('Giao vien GV009', $lesson->teacherName);
    }

    public function test_doi_phong_doi_ten_phong(): void
    {
        $other = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'B201']);
        $this->change($this->entry(1), 'room_changed', ['new_room_id' => $other->id]);

        $lesson = $this->service->forDay($this->student, $this->monday)[0];

        $this->assertSame(TimetableLesson::ROOM_CHANGED, $lesson->status);
        $this->assertSame('B201', $lesson->roomName);
    }

    public function test_thay_doi_cua_ngay_khac_khong_anh_huong(): void
    {
        $entry = $this->entry(1);
        TimetableChange::forceCreate([
            'school_id' => $this->school->id,
            'timetable_entry_id' => $entry->id,
            'change_date' => '2026-11-30',
            'type' => 'cancelled',
        ]);

        $this->assertSame(TimetableLesson::NORMAL, $this->service->forDay($this->student, $this->monday)[0]->status);
    }
}