<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class TeacherImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_then_confirm_creates_teachers_with_subject(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id, 'role' => Role::Admin, 'must_change_password' => false]);
        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'TOAN', 'name' => 'Toán']);
        $head = "Mã giáo viên,Họ tên,Môn học,Ngày sinh,Giới tính,Số điện thoại,Địa chỉ\n";
        $upload = fn (string $row) => $this->actingAs($admin)->post(route('admin.teacher-import.store'), [
            'file' => UploadedFile::fake()->createWithContent('gv.csv', $head.$row),
        ])->assertRedirect(route('admin.teacher-import.preview'));

        $this->actingAs($admin)->get(route('admin.teacher-import.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.teacher-import.template'))->assertOk();

        $upload("GV1,Nguyễn A,Không có,,,,\n");
        $this->get(route('admin.teacher-import.preview'))->assertOk()->assertSee('Môn học không có trong danh mục');
        $this->post(route('admin.teacher-import.confirm'))->assertRedirect(route('admin.teacher-import.preview'));
        $this->assertSame(0, Teacher::count());

        $upload("GV1,Nguyễn A,toán,05/09/1985,Nam,0912345678,Phú Thọ\n");
        $this->post(route('admin.teacher-import.confirm'))->assertSessionHas('credentials');
        $this->assertSame($subject->id, Teacher::sole()->subject_id);
        $this->actingAs($admin)->get(route('admin.teachers.index'))->assertOk()->assertSee('Toán');
    }
}
