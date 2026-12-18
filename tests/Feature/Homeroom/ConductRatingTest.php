<?php

namespace Tests\Feature\Homeroom;

use App\Enums\ConductLevel;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\ConductRating;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\ConductRatingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConductRatingTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private Semester $semester;

    private Semester $semester2;

    private SchoolClass $class;

    private User $teacherUser;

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
        $this->semester2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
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
            'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id,
        ]);

        return $student;
    }

    private function service(): ConductRatingService
    {
        return new ConductRatingService();
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function yearRules(): array
    {
        $rows = [
            // [học kỳ I, học kỳ II, cả năm]
            ['tot', 'tot', 'tot'], ['kha', 'tot', 'tot'], ['dat', 'tot', 'kha'], ['chua_dat', 'tot', 'kha'],
            ['tot', 'kha', 'kha'], ['kha', 'kha', 'kha'], ['dat', 'kha', 'kha'], ['chua_dat', 'kha', 'dat'],
            ['tot', 'dat', 'kha'], ['kha', 'dat', 'dat'], ['dat', 'dat', 'dat'], ['chua_dat', 'dat', 'dat'],
            ['tot', 'chua_dat', 'chua_dat'], ['kha', 'chua_dat', 'chua_dat'],
            ['dat', 'chua_dat', 'chua_dat'], ['chua_dat', 'chua_dat', 'chua_dat'],
        ];

        $cases = [];
        foreach ($rows as [$one, $two, $year]) {
            $cases["I {$one} + II {$two} = {$year}"] = [$one, $two, $year];
        }

        return $cases;
    }

    #[DataProvider('yearRules')]
    public function test_tong_hop_ca_nam_theo_quy_tac(string $one, string $two, string $expected): void
    {
        $this->assertSame(
            ConductLevel::from($expected),
            ConductLevel::forYear(ConductLevel::from($one), ConductLevel::from($two)),
        );
    }

    public function test_luu_theo_lo_va_doc_lai(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');
        $this->student('HS003');

        $saved = $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'tot', 'note' => '  Gương mẫu  '],
            $b->id => ['level' => 'kha', 'note' => ''],
        ]);

        $this->assertSame(2, $saved);

        $rows = $this->service()->forClass($this->class, $this->semester);
        $this->assertCount(3, $rows);

        $byCode = [];
        foreach ($rows as $row) {
            $byCode[$row['student']->student_code] = $row['rating'];
        }

        $this->assertSame(ConductLevel::Tot, $byCode['HS001']->level);
        $this->assertSame('Gương mẫu', $byCode['HS001']->note);
        $this->assertSame(ConductLevel::Kha, $byCode['HS002']->level);
        $this->assertNull($byCode['HS002']->note);
        $this->assertNull($byCode['HS003']);
        $this->assertSame($this->teacherUser->id, $byCode['HS001']->rated_by);
    }

    public function test_luu_lai_ghi_de_va_de_trong_muc_thi_xoa(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'dat'],
            $b->id => ['level' => 'kha'],
        ]);
        $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'tot', 'note' => 'Tiến bộ'],
            $b->id => ['level' => ''],
        ]);

        $this->assertSame(1, ConductRating::query()->count());
        $this->assertSame(ConductLevel::Tot, ConductRating::query()->where('student_id', $a->id)->firstOrFail()->level);
    }

    public function test_muc_sai_hoac_hoc_sinh_ngoai_lop_thi_khong_luu_gi(): void
    {
        $a = $this->student('HS001');
        $outsider = Student::create([
            'school_id' => $this->school->id, 'student_code' => 'HS999',
            'full_name' => 'Hoc sinh HS999', 'date_of_birth' => '2009-01-01',
        ]);

        foreach ([
            [$a->id => ['level' => 'tot'], $outsider->id => ['level' => 'kha']],
            [$a->id => ['level' => 'tot'], $a->id + 1000 => ['level' => 'kha']],
        ] as $items) {
            try {
                $this->service()->save($this->teacherUser, $this->class, $this->semester, $items);
                $this->fail('Phải ném ValidationException.');
            } catch (ValidationException) {
                $this->assertSame(0, ConductRating::query()->count());
            }
        }

        $this->expectException(ValidationException::class);
        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'xuat_sac']]);
    }

    public function test_ghi_chu_qua_255_ky_tu_bi_tu_choi(): void
    {
        $a = $this->student('HS001');

        $this->expectException(ValidationException::class);
        $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'tot', 'note' => str_repeat('a', 256)],
        ]);
    }

    public function test_giao_vien_khac_bi_chan(): void
    {
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);
        $this->service()->save($other, $this->class, $this->semester, [$a->id => ['level' => 'tot']]);
    }

    public function test_hoc_ky_da_khoa_diem_thi_khong_sua_chot_hay_bo_chot(): void
    {
        $a = $this->student('HS001');
        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'tot']]);
        $this->service()->publish($this->teacherUser, $this->class, $this->semester);

        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        foreach ([
            fn () => $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'kha']]),
            fn () => $this->service()->unpublish($this->teacherUser, $this->class, $this->semester),
            fn () => $this->service()->publish($this->teacherUser, $this->class, $this->semester),
        ] as $action) {
            try {
                $action();
                $this->fail('Phải ném ValidationException.');
            } catch (ValidationException) {
                $this->assertSame(ConductLevel::Tot, ConductRating::query()->firstOrFail()->level);
            }
        }
    }

    public function test_chot_can_du_ca_lop_roi_khoa_sua_cho_den_khi_bo_chot(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'tot']]);

        try {
            $this->service()->publish($this->teacherUser, $this->class, $this->semester);
            $this->fail('Thiếu em chưa đánh giá thì không được chốt.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('1 học sinh', $e->errors()['conduct'][0]);
        }

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'tot'],
            $b->id => ['level' => 'dat'],
        ]);

        $this->assertSame(2, $this->service()->publish($this->teacherUser, $this->class, $this->semester));
        $this->assertSame(2, ConductRating::query()->whereNotNull('published_at')->count());

        try {
            $this->service()->save($this->teacherUser, $this->class, $this->semester, [$b->id => ['level' => 'kha']]);
            $this->fail('Đang chốt thì không được sửa.');
        } catch (ValidationException) {
            $this->assertSame(ConductLevel::Dat, ConductRating::query()->where('student_id', $b->id)->firstOrFail()->level);
        }

        $this->assertSame(2, $this->service()->unpublish($this->teacherUser, $this->class, $this->semester));
        $this->assertSame(1, $this->service()->save($this->teacherUser, $this->class, $this->semester, [$b->id => ['level' => 'kha']]));
    }

    public function test_chot_hoac_bo_chot_khi_khong_dung_trang_thai_bi_tu_choi(): void
    {
        $a = $this->student('HS001');

        try {
            $this->service()->unpublish($this->teacherUser, $this->class, $this->semester);
            $this->fail('Chưa chốt thì không bỏ chốt được.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'tot']]);
        $this->service()->publish($this->teacherUser, $this->class, $this->semester);

        $this->expectException(ValidationException::class);
        $this->service()->publish($this->teacherUser, $this->class, $this->semester);
    }

    public function test_ca_nam_chi_co_khi_du_hai_hoc_ky(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => ['level' => 'tot'],
            $b->id => ['level' => 'kha'],
        ]);
        $this->service()->save($this->teacherUser, $this->class, $this->semester2, [$a->id => ['level' => 'dat']]);

        $years = $this->service()->yearLevels($this->class, [$this->semester, $this->semester2]);

        $this->assertSame(ConductLevel::Kha, $years[$a->id]); // I Tốt, II Đạt
        $this->assertNull($years[$b->id]);
    }

    public function test_hoc_ky_khac_nam_hoc_bi_tu_choi(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $foreign = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $otherYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->forClass($this->class, $foreign);
    }

    public function test_ghi_nhat_ky_luu_chot_va_bo_chot(): void
    {
        $a = $this->student('HS001');

        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => ['level' => 'tot']]);
        $this->service()->publish($this->teacherUser, $this->class, $this->semester);
        $this->service()->unpublish($this->teacherUser, $this->class, $this->semester);

        foreach ([ConductRatingService::ACTION_SAVED, ConductRatingService::ACTION_PUBLISHED, ConductRatingService::ACTION_UNPUBLISHED] as $action) {
            $this->assertSame(1, ActivityLog::query()->where('action', $action)->where('user_id', $this->teacherUser->id)->count(), $action);
        }
    }
}
