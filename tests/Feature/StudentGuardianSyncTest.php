<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Attendance\LeaveRequestService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dữ liệu thay đổi thì học sinh và phụ huynh đều phải thấy. */
class StudentGuardianSyncTest extends TestCase
{
    use RefreshDatabase;

    private function family(): array
    {
        $this->seed(DatabaseSeeder::class);
        $student = Student::query()->whereNotNull('parent_user_id')->whereNotNull('user_id')->orderBy('student_code')->firstOrFail();
        $classId = $student->classStudents()->whereNull('left_at')->latest('academic_year_id')->value('class_id');

        return [$student, SchoolClass::query()->findOrFail($classId)->homeroomTeacher];
    }

    public function test_doi_ten_hoc_sinh_khong_mat_lich_su_tin_nhan(): void
    {
        [$student, $teacher] = $this->family();

        foreach ([$student->user, $student->parentUser] as $i => $user) {
            $this->actingAs($user)->post(route('student.messages.store', $student), ['teacher' => $teacher->id, 'body' => "Tin gửi số {$i}"])
                ->assertSessionHasNoErrors();
        }
        $messages = \App\Models\Announcement::query()->where('student_id', $student->id)->whereIn('created_by', [$student->user_id, $student->parent_user_id])->get();

        $student->update(['full_name' => 'Tên Đã Sửa']);

        foreach ($messages as $message) {
            $this->actingAs($teacher->user)->post(route('teacher.messages.reply', $message), ['body' => 'Đã nhận nhé'])
                ->assertRedirect(route('notifications.index'));
        }
        foreach ([$student->user, $student->parentUser] as $i => $user) {
            $this->actingAs($user)->get(route('student.messages', $student))->assertSee("Tin gửi số {$i}")->assertSee('Đã nhận nhé');
        }
    }

    public function test_ket_qua_don_xin_nghi_bao_ca_hoc_sinh_va_phu_huynh(): void
    {
        [$student, $teacher] = $this->family();
        LeaveRequest::query()->where('student_id', $student->id)->delete();
        $service = app(LeaveRequestService::class);

        $leave = $service->submit($student->parentUser, $student, today()->addDays(3), today()->addDays(3), 'Con đi khám');
        $service->decide($teacher->user, $leave, true);

        foreach ([$student->user, $student->parentUser] as $user) {
            $this->actingAs($user)->get(route('notifications.index', ['nhom' => 'nghi']))->assertSee('Đơn xin nghỉ: đã duyệt');
        }
    }
}
