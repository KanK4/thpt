<?php

namespace Tests\Feature\Admin;

use App\Models\Combination;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Việc 13: quản trị tạo, sửa, xóa môn học, tiết học, phòng học và nạp bộ mẫu THPT. */
class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
    }

    public function test_chi_quan_tri_vao_duoc(): void
    {
        $this->get(route('admin.catalog.index'))->assertRedirect(route('login'));

        foreach (['teacher', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get(route('admin.catalog.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.catalog.preset'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.catalog.rooms.store'), ['name' => 'X'])->assertForbidden();
        }
    }

    public function test_them_sua_mon_hoc_va_so_tiet_tung_khoi(): void
    {
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), [
            'code' => 'TOAN', 'name' => ' Toán  học ', 'type' => 'score', 'levels' => ['10' => '105', '11' => '105', '12' => ''],
        ])->assertSessionHasNoErrors();

        $subject = Subject::query()->where('code', 'TOAN')->firstOrFail();
        $this->assertSame('Toán học', $subject->name);
        $this->assertSame([10 => 105, 11 => 105], $subject->levels()->pluck('periods_per_year', 'grade_level')->all());

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.update', $subject), [
            'name' => 'Toán', 'type' => 'comment', 'is_elective' => '1', 'levels' => ['10' => '', '11' => '70', '12' => '70'],
        ])->assertSessionHasNoErrors();

        $subject->refresh();
        $this->assertSame('comment', $subject->type->value);
        $this->assertTrue($subject->is_elective);
        $this->assertSame([11 => 70, 12 => 70], $subject->levels()->pluck('periods_per_year', 'grade_level')->all());

        $this->actingAs($this->admin)->get(route('admin.catalog.index'))->assertOk()->assertSee('TOAN');
    }

    public function test_du_lieu_mon_hoc_sai_hoac_trung_ma_bi_tu_choi(): void
    {
        $base = ['code' => 'VAN', 'name' => 'Văn', 'type' => 'score'];
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), $base)->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), $base)->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), ['code' => 'co dau', 'name' => 'A', 'type' => 'score'])->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), ['code' => 'LY', 'name' => 'Lý', 'type' => 'la'])->assertSessionHasErrors('type');
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.store'), ['code' => 'LY', 'name' => 'Lý', 'type' => 'score', 'levels' => ['10' => '999']])->assertSessionHasErrors('levels.10');

        $this->assertSame(1, Subject::query()->count());
    }

    public function test_xoa_mon_chua_dung_duoc_nhung_mon_trong_to_hop_thi_khong(): void
    {
        $free = Subject::create(['school_id' => $this->school->id, 'code' => 'GDTC', 'name' => 'Thể dục', 'type' => 'comment']);
        $used = Subject::create(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toán', 'type' => 'score']);
        Combination::create(['code' => 'T01', 'name' => 'Thử'])->subjects()->attach($used->id);

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.destroy', $free))->assertSessionHasNoErrors();
        $this->assertNull(Subject::find($free->id));

        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.destroy', $used))->assertSessionHasErrors('delete');
        $this->assertNotNull(Subject::find($used->id));
    }

    public function test_tiet_hoc_kiem_gio_va_trung_so_tiet(): void
    {
        $this->actingAs($this->admin)->post(route('admin.catalog.periods.store'), ['number' => 1, 'start_time' => '07:00', 'end_time' => '07:45'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.catalog.periods.store'), ['number' => 1, 'start_time' => '08:00', 'end_time' => '08:45'])->assertSessionHasErrors('number');
        $this->actingAs($this->admin)->post(route('admin.catalog.periods.store'), ['number' => 2, 'start_time' => '09:00', 'end_time' => '08:00'])->assertSessionHasErrors('end_time');

        $period = Period::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.catalog.periods.update', $period), ['number' => 1, 'start_time' => '07:05', 'end_time' => '07:50'])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('07:05', $period->fresh()->start_time);

        $this->actingAs($this->admin)->post(route('admin.catalog.periods.destroy', $period))->assertSessionHasNoErrors();
        $this->assertSame(0, Period::query()->count());
    }

    public function test_phong_hoc_them_sua_xoa(): void
    {
        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.store'), ['name' => 'A101', 'capacity' => '45'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.store'), ['name' => 'A101'])->assertSessionHasErrors('name');

        $room = Room::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.update', $room), ['name' => 'A102', 'capacity' => ''])->assertSessionHasNoErrors();
        $this->assertSame('A102', $room->fresh()->name);
        $this->assertNull($room->fresh()->capacity);

        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.destroy', $room))->assertSessionHasNoErrors();
        $this->assertSame(0, Room::query()->count());
    }

    public function test_khong_dung_duoc_muc_cua_truong_khac(): void
    {
        $other = School::factory()->create();
        $room = Room::create(['school_id' => $other->id, 'name' => 'Z1']);
        $subject = Subject::create(['school_id' => $other->id, 'code' => 'ZZ', 'name' => 'Z', 'type' => 'score']);

        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.update', $room), ['name' => 'Hack'])->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.catalog.rooms.destroy', $room))->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.catalog.subjects.destroy', $subject))->assertNotFound();
        $this->assertSame('Z1', $room->fresh()->name);
    }

    public function test_nap_bo_mau_chi_them_cai_con_thieu(): void
    {
        $this->actingAs($this->admin)->post(route('admin.catalog.preset'))->assertSessionHasNoErrors();

        $this->assertSame(12, Subject::query()->where('school_id', $this->school->id)->count());
        $this->assertSame(10, Period::query()->where('school_id', $this->school->id)->count());
        $this->assertSame(36, SubjectLevel::query()->count());
        $this->assertSame(5, Combination::query()->count());

        $this->actingAs($this->admin)->post(route('admin.catalog.preset'));
        $this->assertSame(12, Subject::query()->count());
        $this->assertSame(5, Combination::query()->count());
    }
}
