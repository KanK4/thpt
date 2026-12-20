<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Việc 2: quản trị thêm giáo viên, tạo tài khoản phụ huynh, cấp lại mật khẩu, tạm khóa tài khoản.
 */
class AdminAccountsTest extends TestCase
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

    private function teacher(string $code, ?School $school = null): Teacher
    {
        $school ??= $this->school;
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $school->id, 'username' => 'GV'.$code]);

        return Teacher::create(['school_id' => $school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => 'Giao vien '.$code]);
    }

    private function student(string $code, bool $withParent = false): Student
    {
        $parent = $withParent
            ? User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id, 'username' => 'PH'.$code])
            : null;

        return Student::create([
            'school_id' => $this->school->id,
            'parent_user_id' => $parent?->id,
            'student_code' => $code,
            'full_name' => 'Hoc sinh '.$code,
            'date_of_birth' => '2008-03-15',
        ]);
    }

    public function test_khach_va_vai_tro_khac_khong_vao_duoc(): void
    {
        $this->get(route('admin.teachers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.parents.index'))->assertRedirect(route('login'));

        foreach (['teacher', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get(route('admin.teachers.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.teachers.store'), [])->assertForbidden();
            $this->actingAs($user)->get(route('admin.parents.index'))->assertForbidden();
        }
    }

    public function test_trang_danh_sach_hien_thi(): void
    {
        $this->teacher('001');
        $this->student('S01');

        $this->actingAs($this->admin)->get(route('admin.teachers.index'))->assertOk()->assertSee('Giao vien 001');
        $this->actingAs($this->admin)->get(route('admin.parents.index'))->assertOk()->assertSee('Hoc sinh S01');
    }

    public function test_them_nhieu_giao_vien_bo_qua_dong_trong_va_chi_tra_mat_khau_mot_lan(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.teachers.store'), [
            'teachers' => [
                0 => ['teacher_code' => '101', 'full_name' => 'Nguyen Van A', 'phone' => '0912345678'],
                1 => ['teacher_code' => '', 'full_name' => '', 'phone' => ''],
                2 => ['teacher_code' => '102', 'full_name' => 'Tran Thi B', 'phone' => ''],
            ],
        ]);

        $response->assertRedirect(route('admin.teachers.index'));
        $this->assertSame(2, Teacher::query()->where('school_id', $this->school->id)->count());

        $credentials = session('credentials');
        $this->assertCount(2, $credentials);
        $this->assertSame('GV101', $credentials[0]['username']);

        $user = User::query()->where('username', 'GV101')->firstOrFail();
        $this->assertSame('teacher', $user->role->value);
        $this->assertTrue(Hash::check($credentials[0]['password'], $user->password));

        $log = ActivityLog::query()->where('action', ActivityAction::TeachersCreated->value)->firstOrFail();
        $this->assertSame(2, $log->details['count']);
        $this->assertStringNotContainsString($credentials[0]['password'], json_encode($log->details));
    }

    public function test_ma_trung_thi_khong_tao_gi(): void
    {
        $this->teacher('101');

        $this->actingAs($this->admin)->post(route('admin.teachers.store'), [
            'teachers' => [
                0 => ['teacher_code' => '200', 'full_name' => 'Nguoi moi'],
                1 => ['teacher_code' => '101', 'full_name' => 'Trung ma'],
            ],
        ])->assertSessionHasErrors('teachers.1.teacher_code');

        $this->assertSame(1, Teacher::query()->count());
        $this->assertNull(User::query()->where('username', 'GV200')->first());
    }

    public function test_du_lieu_sai_bi_tu_choi(): void
    {
        $this->actingAs($this->admin)->post(route('admin.teachers.store'), ['teachers' => []])->assertSessionHasErrors('teachers');

        $this->actingAs($this->admin)->post(route('admin.teachers.store'), [
            'teachers' => [0 => ['teacher_code' => 'co dau cach', 'full_name' => 'A']],
        ])->assertSessionHasErrors('teachers.0.teacher_code');

        $this->assertSame(0, Teacher::query()->count());
    }

    public function test_cap_lai_mat_khau_giao_vien(): void
    {
        $teacher = $this->teacher('101');
        $old = $teacher->user->password;

        $this->actingAs($this->admin)->post(route('admin.teachers.reset', $teacher))->assertRedirect();

        $teacher->user->refresh();
        $this->assertNotSame($old, $teacher->user->password);
        $this->assertTrue(Hash::check(session('credentials')[0]['password'], $teacher->user->password));
        $this->assertNotNull(ActivityLog::query()->where('action', ActivityAction::PasswordReset->value)->first());
    }

    public function test_khong_dung_duoc_giao_vien_truong_khac(): void
    {
        $other = School::factory()->create();
        $foreign = $this->teacher('900', $other);

        $this->actingAs($this->admin)->post(route('admin.teachers.reset', $foreign))->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.teachers.toggle', $foreign))->assertNotFound();
    }

    public function test_tam_khoa_va_mo_lai_tai_khoan(): void
    {
        $teacher = $this->teacher('101');

        $this->actingAs($this->admin)->post(route('admin.teachers.toggle', $teacher))->assertRedirect();
        $this->assertFalse($teacher->user->fresh()->is_active);
        $this->assertNotNull(ActivityLog::query()->where('action', ActivityAction::UserDeactivated->value)->first());

        $this->actingAs($this->admin)->post(route('admin.teachers.toggle', $teacher))->assertRedirect();
        $this->assertTrue($teacher->user->fresh()->is_active);
    }

    public function test_tao_tai_khoan_phu_huynh_con_thieu(): void
    {
        $student = $this->student('S01');

        $this->actingAs($this->admin)->post(route('admin.parents.store'), ['student_code' => 'S01'])
            ->assertRedirect(route('admin.parents.index'));

        $student->refresh();
        $this->assertNotNull($student->parent_user_id);
        $parent = User::findOrFail($student->parent_user_id);
        $this->assertSame('PHS01', $parent->username);
        $this->assertSame('parent', $parent->role->value);
        $this->assertTrue(Hash::check(session('credentials')[0]['password'], $parent->password));
    }

    public function test_hoc_sinh_da_co_phu_huynh_hoac_khong_ton_tai_bi_tu_choi(): void
    {
        $this->student('S02', true);

        $this->actingAs($this->admin)->post(route('admin.parents.store'), ['student_code' => 'S02'])
            ->assertSessionHasErrors('student_code');
        $this->actingAs($this->admin)->post(route('admin.parents.store'), ['student_code' => 'KHONG-CO'])
            ->assertSessionHasErrors('student_code');
    }

    public function test_cap_lai_mat_khau_va_tam_khoa_phu_huynh(): void
    {
        $student = $this->student('S03', true);

        $this->actingAs($this->admin)->post(route('admin.parents.reset', $student))->assertRedirect();
        $this->assertTrue(Hash::check(session('credentials')[0]['password'], $student->parentUser->fresh()->password));

        $this->actingAs($this->admin)->post(route('admin.parents.toggle', $student))->assertRedirect();
        $this->assertFalse($student->parentUser->fresh()->is_active);
    }

    public function test_tai_khoan_quan_tri_khong_bi_tac_dong(): void
    {
        $service = app(\App\Services\Accounts\AccountService::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $service->resetPassword($this->admin, $this->admin);
    }
}
