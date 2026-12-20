<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Việc 4: quản trị gửi thông báo cho cả trường, theo vai trò hoặc theo lớp.
 */
class AdminAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private AcademicYear $year;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        $this->year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => '12A1', 'grade_level' => 12,
        ]);
    }

    private function teacherUser(string $code, ?School $school = null, bool $active = true): User
    {
        $school ??= $this->school;
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id, 'is_active' => $active]);
        Teacher::create(['school_id' => $school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => 'Giao vien '.$code]);

        return $user;
    }

    /** @return array{0: User, 1: User} tài khoản học sinh, tài khoản phụ huynh */
    private function studentInClass(string $code, bool $inClass = true): array
    {
        $studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $guardian = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);
        $student = Student::create([
            'school_id' => $this->school->id, 'user_id' => $studentUser->id, 'parent_user_id' => $guardian->id,
            'student_code' => $code, 'full_name' => 'Hoc sinh '.$code, 'date_of_birth' => '2009-01-01',
        ]);

        if ($inClass) {
            ClassStudent::create(['class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->year->id]);
        }

        return [$studentUser, $guardian];
    }

    private function payload(array $override = []): array
    {
        return $override + ['audience' => 'all', 'title' => 'Hop phu huynh', 'body' => 'Sang thu Bay hop luc 7h.'];
    }

    /** @return list<int> */
    private function recipientIds(): array
    {
        return AnnouncementRecipient::query()->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
    }

    public function test_khach_va_giao_vien_khong_vao_duoc(): void
    {
        $this->get(route('admin.announcements.create'))->assertRedirect(route('login'));
        $this->post(route('admin.announcements.store'), $this->payload())->assertRedirect(route('login'));

        $teacher = $this->teacherUser('01');
        $this->actingAs($teacher)->get(route('admin.announcements.create'))->assertForbidden();
        $this->actingAs($teacher)->post(route('admin.announcements.store'), $this->payload())->assertForbidden();
    }

    public function test_trang_gui_thong_bao_hien_lop_va_menu(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.announcements.create'))
            ->assertOk()
            ->assertSee('Gửi thông báo')
            ->assertSee('12A1')
            ->assertSee(route('admin.announcements.create'), false);
    }

    public function test_gui_cho_giao_vien_chi_toi_giao_vien_dang_hoat_dong_cung_truong(): void
    {
        $t1 = $this->teacherUser('01');
        $this->teacherUser('02', null, false);
        $this->teacherUser('03', School::factory()->create());
        $this->studentInClass('HS001');

        $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), $this->payload(['audience' => 'teachers']))
            ->assertRedirect(route('admin.announcements.create'))
            ->assertSessionHas('status', 'Đã gửi thông báo tới 1 tài khoản.');

        $this->assertSame([$t1->id], $this->recipientIds());
        $this->assertSame($this->admin->id, Announcement::query()->firstOrFail()->created_by);
    }

    public function test_gui_ca_truong_gom_giao_vien_hoc_sinh_phu_huynh(): void
    {
        $t = $this->teacherUser('01');
        [$s, $g] = $this->studentInClass('HS001');

        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload());

        $expected = [$t->id, $s->id, $g->id];
        sort($expected);
        $this->assertSame($expected, $this->recipientIds());
    }

    public function test_gui_cho_phu_huynh_cua_lop_bo_hoc_sinh_lop_khac(): void
    {
        [, $g1] = $this->studentInClass('HS001');
        $this->studentInClass('HS002', false);

        $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), $this->payload(['audience' => 'class_parents', 'class_id' => $this->class->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame([$g1->id], $this->recipientIds());
        $this->assertSame($this->class->id, Announcement::query()->firstOrFail()->class_id);
    }

    public function test_gui_cho_giao_vien_cua_lop_gom_giao_vien_chu_nhiem(): void
    {
        $t = $this->teacherUser('01');
        $this->teacherUser('02');
        $this->class->update(['homeroom_teacher_id' => Teacher::query()->where('user_id', $t->id)->value('id')]);

        $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), $this->payload(['audience' => 'class_teachers', 'class_id' => $this->class->id]));

        $this->assertSame([$t->id], $this->recipientIds());
    }

    public function test_ghi_nhat_ky_va_hien_trong_lich_su(): void
    {
        $this->teacherUser('01');

        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['audience' => 'teachers']));

        $log = ActivityLog::query()->where('action', ActivityAction::AnnouncementSent->value)->firstOrFail();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('teachers', $log->details['audience']);
        $this->assertSame(1, $log->details['recipients']);

        $this->actingAs($this->admin)->get(route('admin.announcements.create'))->assertOk()->assertSee('Hop phu huynh')->assertSee('Toàn bộ giáo viên');
    }

    public function test_kiem_tra_du_lieu_nhap(): void
    {
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['title' => '']))->assertSessionHasErrors('title');
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['body' => '']))->assertSessionHasErrors('body');
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['audience' => 'abc']))->assertSessionHasErrors('audience');
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['audience' => 'class_all']))->assertSessionHasErrors('class_id');
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['title' => str_repeat('a', 201)]))->assertSessionHasErrors('title');

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_khong_gui_duoc_cho_lop_cua_truong_khac(): void
    {
        $other = School::factory()->create();
        $year = AcademicYear::forceCreate(['school_id' => $other->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $foreign = SchoolClass::forceCreate(['school_id' => $other->id, 'academic_year_id' => $year->id, 'name' => '10B1', 'grade_level' => 10]);

        $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), $this->payload(['audience' => 'class_all', 'class_id' => $foreign->id]))
            ->assertSessionHasErrors('class_id');

        $this->assertSame(0, Announcement::query()->count());
    }

    public function test_nhom_khong_co_ai_thi_khong_tao_thong_bao(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), $this->payload(['audience' => 'teachers']))
            ->assertSessionHasErrors('audience');

        $this->assertSame(0, Announcement::query()->count());
        $this->assertSame(0, ActivityLog::query()->where('action', ActivityAction::AnnouncementSent->value)->count());
    }

    public function test_nguoi_nhan_thay_thong_bao_o_trang_thong_bao(): void
    {
        $t = $this->teacherUser('01');

        $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->payload(['audience' => 'teachers']));

        $this->actingAs($t)->get(route('notifications.index'))->assertOk()->assertSee('Hop phu huynh');
    }
}
