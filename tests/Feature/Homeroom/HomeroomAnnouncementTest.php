<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AnnouncementType;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeroomAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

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
        Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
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

    /** @return array{0: Student, 1: ?User, 2: ?User} học sinh, tài khoản học sinh, tài khoản phụ huynh */
    private function student(string $code, bool $withUser = true, bool $withGuardian = true, bool $left = false): array
    {
        $studentUser = $withUser ? User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]) : null;
        $guardian = $withGuardian ? User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]) : null;

        $student = Student::create([
            'school_id' => $this->school->id, 'user_id' => $studentUser?->id, 'parent_user_id' => $guardian?->id,
            'student_code' => $code, 'full_name' => "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01',
        ]);

        $row = ['class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id];
        $left ? ClassStudent::forceCreate($row + ['left_at' => '2026-10-01']) : ClassStudent::create($row);

        return [$student, $studentUser, $guardian];
    }

    private function payload(array $override = []): array
    {
        return $override + ['title' => 'Hop phu huynh', 'body' => 'Sang thu Bay hop luc 7h.', 'audience' => 'all'];
    }

    private function postUrl(): string
    {
        return route('teacher.homeroom.announce.store', $this->class);
    }

    /** @return list<int> */
    private function recipientIds(): array
    {
        return AnnouncementRecipient::query()->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
    }

    public function test_gui_cho_hoc_sinh_va_phu_huynh_bo_em_da_roi_lop(): void
    {
        [, $u1, $g1] = $this->student('HS001');
        [, $u2] = $this->student('HS002', true, false);
        $this->student('HS003', true, true, true);

        $this->actingAs($this->teacherUser)
            ->post($this->postUrl(), $this->payload())
            ->assertRedirect(route('teacher.homeroom.announce', $this->class))
            ->assertSessionHas('status', 'Đã gửi thông báo cho 3 tài khoản.');

        $expected = [$u1->id, $g1->id, $u2->id];
        sort($expected);
        $this->assertSame($expected, $this->recipientIds());

        $announcement = Announcement::query()->sole();
        $this->assertSame(AnnouncementType::General, $announcement->type);
        $this->assertSame($this->class->id, $announcement->class_id);
        $this->assertSame($this->teacherUser->id, $announcement->created_by);
        $this->assertStringContainsString('Sang thu Bay hop luc 7h.', $announcement->body);
        $this->assertStringContainsString($this->teacherUser->full_name, $announcement->body);
        $this->assertStringContainsString('lớp 12A1', $announcement->body);
    }

    public function test_chi_gui_cho_hoc_sinh_hoac_chi_phu_huynh(): void
    {
        [, $u1, $g1] = $this->student('HS001');

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['audience' => 'students']))->assertSessionHasNoErrors();
        $this->assertSame([$u1->id], $this->recipientIds());

        AnnouncementRecipient::query()->delete();
        Announcement::query()->delete();

        $this->post($this->postUrl(), $this->payload(['audience' => 'guardians']))->assertSessionHasNoErrors();
        $this->assertSame([$g1->id], $this->recipientIds());
    }

    public function test_thieu_truong_hoac_doi_tuong_la_bi_tu_choi_va_khong_tao_gi(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->post($this->postUrl(), $this->payload(['title' => '']))
            ->assertSessionHasErrors('title');
        $this->post($this->postUrl(), $this->payload(['body' => str_repeat('a', 2001)]))->assertSessionHasErrors('body');
        $this->post($this->postUrl(), $this->payload(['audience' => 'teachers']))->assertSessionHasErrors('audience');

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_nhom_khong_co_tai_khoan_thi_bao_loi_va_khong_tao_gi(): void
    {
        $this->student('HS001', false, false);

        $this->actingAs($this->teacherUser)
            ->post($this->postUrl(), $this->payload())
            ->assertSessionHasErrors('audience');

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_hoc_sinh_nhan_duoc_thong_bao_trong_hop_thu_cua_minh(): void
    {
        [, $u1] = $this->student('HS001', true, false);

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['title' => 'Tin cho lop']));

        $this->assertSame(1, AnnouncementRecipient::query()->where('user_id', $u1->id)->whereNull('read_at')->count());
        $this->assertSame(0, AnnouncementRecipient::query()->where('user_id', $this->teacherUser->id)->count());
    }

    public function test_trang_soan_hien_so_nguoi_nhan_va_lich_su_da_doc(): void
    {
        [, $u1] = $this->student('HS001');
        $this->student('HS002');

        $this->actingAs($this->teacherUser)->post($this->postUrl(), $this->payload(['title' => 'Tin da gui']));
        AnnouncementRecipient::query()->where('user_id', $u1->id)->update(['read_at' => now()]);

        $this->get(route('teacher.homeroom.announce', $this->class))
            ->assertOk()
            ->assertViewIs('teacher.homeroom.announce')
            ->assertSee('Gửi thông báo lớp 12A1')
            ->assertSee('Học sinh và phụ huynh (4 tài khoản)')
            ->assertSee('Tin da gui')
            ->assertSee('1/4 đã đọc');
    }

    public function test_trang_dashboard_co_lien_ket_gui_thong_bao(): void
    {
        $this->actingAs($this->teacherUser)
            ->get(route('teacher.homeroom.show', $this->class))
            ->assertOk()
            ->assertSee('href="'.route('teacher.homeroom.announce', $this->class).'"', false);
    }

    public function test_giao_vien_khac_va_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $this->student('HS001');
        [$other] = $this->teacher('GV002');
        $getUrl = route('teacher.homeroom.announce', $this->class);

        $this->actingAs($other)->get($getUrl)->assertForbidden();
        $this->actingAs($other)->post($this->postUrl(), $this->payload())->assertForbidden();

        foreach (['student', 'guardian', 'admin'] as $state) {
            $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get($getUrl)->assertForbidden();
            $this->actingAs($user)->post($this->postUrl(), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Announcement::query()->count());

        $this->app['auth']->forgetGuards();
        $this->get($getUrl)->assertRedirect(route('login'));
        $this->post($this->postUrl(), $this->payload())->assertRedirect(route('login'));
    }
}