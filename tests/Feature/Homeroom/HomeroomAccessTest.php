<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\HomeroomClassService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class HomeroomAccessTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private User $teacherUser;

    private Teacher $teacher;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->year = $this->academicYear('2026-2027', true);
        [$this->teacherUser, $this->teacher] = $this->teacher('GV001');
        $this->class = $this->classNamed('12A1', $this->year, $this->teacher);
    }

    private function academicYear(string $name, bool $current): AcademicYear
    {
        $start = (int) substr($name, 0, 4);

        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $start.'-09-05',
            'end_date' => ($start + 1).'-05-31',
            'is_current' => $current,
        ]);
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => $code,
            'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function classNamed(string $name, AcademicYear $year, ?Teacher $homeroom): SchoolClass
    {
        return SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $name,
            'grade_level' => 12,
            'homeroom_teacher_id' => $homeroom?->id,
        ]);
    }

    private function studentIn(SchoolClass $class, string $code, ?string $leftAt = null): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'academic_year_id' => $class->academic_year_id,
            'left_at' => $leftAt,
        ]);

        return $student;
    }

    private function allows(User $user, SchoolClass $class): bool
    {
        return Gate::forUser($user)->allows('manageHomeroom', $class);
    }

    public function test_chi_giao_vien_chu_nhiem_cua_lop_duoc_phep(): void
    {
        [$other] = $this->teacher('GV002');

        $this->assertTrue($this->allows($this->teacherUser, $this->class));
        $this->assertFalse($this->allows($other, $this->class));

        foreach (['admin', 'student', 'guardian'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->assertFalse($this->allows($user, $this->class), $state);
        }
    }

    public function test_lop_cua_nam_hoc_cu_va_lop_chua_co_chu_nhiem_bi_tu_choi(): void
    {
        $old = $this->classNamed('11A1', $this->academicYear('2025-2026', false), $this->teacher);
        $none = $this->classNamed('12A2', $this->year, null);

        $this->assertFalse($this->allows($this->teacherUser, $old));
        $this->assertFalse($this->allows($this->teacherUser, $none));
    }

    public function test_khac_truong_bi_tu_choi(): void
    {
        $this->teacherUser->forceFill(['school_id' => School::factory()->create()->id])->save();

        $this->assertFalse($this->allows($this->teacherUser, $this->class));
    }

    public function test_danh_sach_lop_chu_nhiem_chi_gom_nam_hoc_hien_tai(): void
    {
        $this->classNamed('11A1', $this->academicYear('2025-2026', false), $this->teacher);
        [$other] = $this->teacher('GV002');
        $service = new HomeroomClassService();

        $this->assertSame([$this->class->id], $service->classesFor($this->teacherUser)->modelKeys());
        $this->assertSame([], $service->classesFor($other)->modelKeys());
    }

    public function test_danh_sach_hoc_sinh_theo_ma_va_bo_em_da_roi_lop(): void
    {
        $second = $this->studentIn($this->class, 'HS002');
        $first = $this->studentIn($this->class, 'HS001');
        $this->studentIn($this->class, 'HS003', '2026-10-01');

        $this->assertSame(
            [$first->id, $second->id],
            (new HomeroomClassService())->studentsOf($this->class)->modelKeys(),
        );
    }
}
