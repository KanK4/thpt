<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\HomeroomComment;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\HomeroomCommentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

/** Lưu và đọc nhận xét học bạ chung của GVCN (nhóm G1). */
class HomeroomCommentServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private Semester $semester2;

    private SchoolClass $class;

    private User $teacherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->semester2 = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2,
            'start_date' => '2027-01-16', 'end_date' => '2027-05-31',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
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

    private function student(string $code, bool $inClass = true): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code,
            'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);

        if ($inClass) {
            ClassStudent::create([
                'class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id,
            ]);
        }

        return $student;
    }

    private function service(): HomeroomCommentService
    {
        return $this->app->make(HomeroomCommentService::class);
    }

    private function failsWithComment(callable $call): void
    {
        try {
            $call();
            $this->fail('Phải ném ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('comment', $e->errors());
        }
    }

    public function test_luu_cap_nhat_va_xoa_khi_de_trong(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $saved = $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => '  Em chăm chỉ.  ',
            $b->id => 'Em cần cố gắng hơn.',
        ]);

        $this->assertSame(2, $saved);
        $this->assertSame('Em chăm chỉ.', HomeroomComment::where('student_id', $a->id)->value('content'));

        $saved = $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => 'Em tiến bộ rõ rệt.',
            $b->id => '   ',
        ]);

        $this->assertSame(1, $saved);
        $this->assertSame(1, HomeroomComment::count());
        $this->assertSame('Em tiến bộ rõ rệt.', HomeroomComment::where('student_id', $a->id)->value('content'));
        $this->assertSame(2, ActivityLog::where('action', HomeroomCommentService::ACTION_SAVED)->count());
    }

    public function test_for_class_tra_ve_nhan_xet_theo_hoc_ky(): void
    {
        $a = $this->student('HS001');
        $this->student('HS002');
        $this->service()->save($this->teacherUser, $this->class, $this->semester, [$a->id => 'Nhận xét HK1']);

        $rows = $this->service()->forClass($this->class, $this->semester);
        $this->assertCount(2, $rows);
        $this->assertSame('Nhận xét HK1', $rows[0]['comment']->content);
        $this->assertNull($rows[1]['comment']);

        $rows2 = $this->service()->forClass($this->class, $this->semester2);
        $this->assertNull($rows2[0]['comment']);
    }

    public function test_giao_vien_khac_khong_duoc_luu(): void
    {
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->expectException(AuthorizationException::class);
        $this->service()->save($other, $this->class, $this->semester, [$a->id => 'Nhận xét']);
    }

    public function test_hoc_ky_da_khoa_diem_thi_khong_luu(): void
    {
        $a = $this->student('HS001');
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->failsWithComment(fn () => $this->service()->save($this->teacherUser, $this->class, $this->semester->fresh(), [$a->id => 'Nhận xét']));
        $this->assertSame(0, HomeroomComment::count());
    }

    public function test_hoc_sinh_ngoai_lop_va_nhan_xet_qua_dai_khong_luu_gi(): void
    {
        $a = $this->student('HS001');
        $outside = $this->student('HS900', false);

        $this->failsWithComment(fn () => $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => 'Hợp lệ',
            $outside->id => 'Ngoài lớp',
        ]));

        $this->failsWithComment(fn () => $this->service()->save($this->teacherUser, $this->class, $this->semester, [
            $a->id => str_repeat('a', HomeroomCommentService::MAX_LENGTH + 1),
        ]));

        $this->assertSame(0, HomeroomComment::count());
    }

    public function test_hoc_ky_khac_nam_hoc_cua_lop_bi_tu_choi(): void
    {
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $old = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $otherYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->service()->forClass($this->class, $old);
    }
}
