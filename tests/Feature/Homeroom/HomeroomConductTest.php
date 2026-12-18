<?php

namespace Tests\Feature\Homeroom;

use App\Enums\ConductLevel;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\ConductRating;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang đánh giá rèn luyện của GVCN qua HTTP (nghiệp vụ chi tiết đã có ở ConductRatingTest). */
class HomeroomConductTest extends TestCase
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

    private function pageUrl(?Semester $semester = null): string
    {
        return route('teacher.homeroom.conduct', ['schoolClass' => $this->class, 'semester' => ($semester ?? $this->semester)->id]);
    }

    /** @param array<int, array<string, string>> $items */
    private function save(array $items, ?Semester $semester = null)
    {
        return $this->actingAs($this->teacherUser)->post(
            route('teacher.homeroom.conduct.store', $this->class),
            ['semester' => ($semester ?? $this->semester)->id, 'items' => $items],
        );
    }

    public function test_gvcn_mo_duoc_trang_va_thay_danh_sach_lop(): void
    {
        $this->student('HS001');
        $this->student('HS002');

        $this->actingAs($this->teacherUser)
            ->get($this->pageUrl())
            ->assertOk()
            ->assertViewIs('teacher.homeroom.conduct')
            ->assertSee('Đánh giá rèn luyện lớp 12A1')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Hoc sinh HS002')
            ->assertSee('Lưu đánh giá')
            ->assertSee('Chưa chốt');
    }

    public function test_luu_theo_lo_roi_trang_hien_lai_muc_da_chon(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->save([
            $a->id => ['level' => 'tot', 'note' => 'Gương mẫu'],
            $b->id => ['level' => ''],
        ])->assertRedirect($this->pageUrl())->assertSessionHas('status');

        $this->assertSame(1, ConductRating::query()->count());
        $this->assertSame(ConductLevel::Tot, ConductRating::query()->where('student_id', $a->id)->firstOrFail()->level);

        $this->actingAs($this->teacherUser)
            ->get($this->pageUrl())
            ->assertSee('Gương mẫu')
            ->assertSee('value="tot" selected', false)
            ->assertSee('Đã đánh giá');
    }

    public function test_muc_sai_thi_quay_lai_kem_loi_va_khong_luu(): void
    {
        $a = $this->student('HS001');

        $this->save([$a->id => ['level' => 'xuat_sac']])->assertSessionHasErrors('conduct');

        $this->assertSame(0, ConductRating::query()->count());
    }

    public function test_chot_thieu_em_bi_tu_choi_du_em_thi_chot_duoc_va_trang_khoa_sua(): void
    {
        $a = $this->student('HS001');
        $b = $this->student('HS002');

        $this->save([$a->id => ['level' => 'tot']]);

        $publish = route('teacher.homeroom.conduct.publish', $this->class);

        $this->actingAs($this->teacherUser)
            ->post($publish, ['semester' => $this->semester->id])
            ->assertSessionHasErrors('conduct');

        $this->save([$a->id => ['level' => 'tot'], $b->id => ['level' => 'dat']]);

        $this->actingAs($this->teacherUser)
            ->post($publish, ['semester' => $this->semester->id])
            ->assertRedirect($this->pageUrl())
            ->assertSessionHas('status');

        $this->assertSame(2, ConductRating::query()->whereNotNull('published_at')->count());

        $this->actingAs($this->teacherUser)
            ->get($this->pageUrl())
            ->assertOk()
            ->assertSee('Đã chốt')
            ->assertSee('Bỏ chốt')
            ->assertDontSee('Lưu đánh giá')
            ->assertDontSee('name="items[', false);

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.conduct.unpublish', $this->class), ['semester' => $this->semester->id])
            ->assertRedirect($this->pageUrl());

        $this->actingAs($this->teacherUser)->get($this->pageUrl())->assertSee('Lưu đánh giá');
    }

    public function test_hoc_ky_da_khoa_diem_thi_chi_xem(): void
    {
        $a = $this->student('HS001');
        $this->save([$a->id => ['level' => 'kha']]);
        $this->semester->forceFill(['grades_locked_at' => now()])->save();

        $this->actingAs($this->teacherUser)
            ->get($this->pageUrl())
            ->assertOk()
            ->assertSee('Học kỳ đã khóa điểm')
            ->assertDontSee('Lưu đánh giá')
            ->assertDontSee('name="items[', false)
            ->assertDontSee('name="semester"', false);

        $this->save([$a->id => ['level' => 'tot']])->assertSessionHasErrors('conduct');
        $this->assertSame(ConductLevel::Kha, ConductRating::query()->firstOrFail()->level);
    }

    public function test_cot_ca_nam_chi_hien_khi_du_hai_hoc_ky(): void
    {
        $a = $this->student('HS001');

        $this->save([$a->id => ['level' => 'tot']]);
        $this->actingAs($this->teacherUser)->get($this->pageUrl())->assertDontSee('Cả năm');

        $this->save([$a->id => ['level' => 'dat']], $this->semester2);
        $this->actingAs($this->teacherUser)->get($this->pageUrl($this->semester2))->assertSee('Cả năm')->assertSee('Khá');
    }

    public function test_hoc_ky_cua_nam_khac_bi_404(): void
    {
        $this->student('HS001');
        $otherYear = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $foreign = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $otherYear->id, 'number' => 1,
            'start_date' => '2025-09-05', 'end_date' => '2026-01-15',
        ]);

        $this->actingAs($this->teacherUser)
            ->post(route('teacher.homeroom.conduct.publish', $this->class), ['semester' => $foreign->id])
            ->assertNotFound();
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_chan(): void
    {
        $a = $this->student('HS001');
        [$other] = $this->teacher('GV002');

        $this->actingAs($other)->get($this->pageUrl())->assertForbidden();
        $this->actingAs($other)
            ->post(route('teacher.homeroom.conduct.store', $this->class), ['semester' => $this->semester->id, 'items' => [$a->id => ['level' => 'tot']]])
            ->assertForbidden();
        $this->assertSame(0, ConductRating::query()->count());

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($this->pageUrl())->assertForbidden();
        }
    }

    public function test_khach_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get($this->pageUrl())->assertRedirect(route('login'));
    }

    public function test_dashboard_co_nut_ren_luyen(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.homeroom.show', ['schoolClass' => $this->class, 'semester' => $this->semester->id]))
            ->assertOk()
            ->assertSee('href="'.$this->pageUrl().'"', false)
            ->assertSee('Rèn luyện');
    }
}