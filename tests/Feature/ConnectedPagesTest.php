<?php

namespace Tests\Feature;

use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectedPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_and_homework_toggle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $homework = Homework::query()->firstOrFail();
        $student = Student::query()->whereHas('classStudents', fn ($q) => $q->where('class_id', $homework->class_id)->whereNull('left_at'))->firstOrFail();
        $url = route('student.homework.done', [$student, $homework->id]);

        $this->actingAs($student->user)->postJson($url, ['done' => 1])->assertOk()->assertJson(['done' => true]);
        $this->assertNotNull(HomeworkStatus::query()->where('student_id', $student->id)->value('completed_at'));
        $this->actingAs($student->user)->get(route('student.homework', $student))->assertOk();
        $this->actingAs($student->user)->get(route('student.dashboard', $student))->assertOk()->assertSee('Giáo viên chủ nhiệm lớp');

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->postJson($url, ['done' => 0])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.attendance.index', ['ngay' => 'sai', 'don' => 'tat-ca']))->assertOk();
        $this->actingAs($admin)->get(route('admin.semesters.index'))->assertOk();
        $this->actingAs($admin)->get(route('student.dashboard', $student))->assertOk()->assertSee('quyền quản trị');
        $this->actingAs($student->user)->get(route('admin.attendance.index'))->assertForbidden();
    }

    public function test_parent_with_two_children_and_message(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$a, $b] = Student::query()->whereNotNull('parent_user_id')->orderBy('student_code')->limit(2)->get()->all();
        $parent = $a->parentUser;
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $b->forceFill(['parent_user_id' => null])->save();
        $this->actingAs($admin)->post(route('admin.parents.link'), ['link_code' => $b->student_code, 'link_parent' => $parent->username])
            ->assertSessionHasNoErrors();
        $this->actingAs($parent)->get(route('student.dashboard', $b))->assertOk()->assertSee($a->full_name);

        $teacher = \App\Models\SchoolClass::query()->findOrFail($a->classStudents()->whereNull('left_at')->latest('academic_year_id')->value('class_id'))->homeroomTeacher;
        $this->actingAs($parent)->post(route('student.messages.store', $a), ['teacher' => $teacher->id, 'body' => 'Xin chào thầy cô'])
            ->assertRedirect(route('student.messages', $a));
        $this->actingAs($parent)->get(route('student.messages', $a))->assertOk()->assertSee('Xin chào thầy cô');
        $this->actingAs($teacher->user)->get(route('notifications.index'))->assertOk()->assertSee('Tin nhắn phụ huynh');
        // Học sinh nhắn được giáo viên bộ môn của lớp, không nhắn được giáo viên ngoài lớp.
        $classId = $a->classStudents()->whereNull('left_at')->latest('academic_year_id')->value('class_id');
        $taught = \App\Models\TeachingAssignment::query()->where('class_id', $classId)->pluck('teacher_id');
        $subjectTeacher = \App\Models\Teacher::query()->whereIn('id', $taught)->whereKeyNot($teacher->id)->whereNotNull('user_id')->firstOrFail();
        $outsider = \App\Models\Teacher::query()->whereNotIn('id', $taught->push($teacher->id))->firstOrFail();
        $this->actingAs($a->user)->post(route('student.messages.store', $a), ['teacher' => $subjectTeacher->id, 'body' => 'Em muốn hỏi bài'])
            ->assertSessionHasNoErrors();
        $this->actingAs($subjectTeacher->user)->get(route('notifications.index'))->assertSee('Em muốn hỏi bài');
        $this->actingAs($a->user)->post(route('student.messages.store', $a), ['teacher' => $outsider->id, 'body' => 'Em muốn hỏi bài'])
            ->assertSessionHasErrors('teacher');
        // Học sinh không xem được trang của bạn khác, và không xem được trang của bạn khác.
        $this->actingAs($a->user)->post(route('student.messages.store', $a), ['teacher' => $teacher->id, 'body' => 'Em muốn góp ý'])
            ->assertSessionHasNoErrors();
        $this->actingAs($a->user)->get(route('student.messages', $b))->assertForbidden();
        $fromStudent = \App\Models\Announcement::query()->where('created_by', $a->user_id)->latest('id')->firstOrFail();
        $this->actingAs($teacher->user)->post(route('teacher.messages.reply', $fromStudent), ['body' => 'Cô nghe em'])
            ->assertRedirect(route('notifications.index'));
        $this->actingAs($a->user)->get(route('student.messages', $a))->assertSee('Cô nghe em');
        $this->actingAs($teacher->user)->get(route('notifications.index', ['nhom' => 'hs']))
            ->assertSee('Tin nhắn học sinh')->assertDontSee('Tin nhắn phụ huynh:');

        $message = \App\Models\Announcement::query()->where('created_by', $parent->id)->latest('id')->firstOrFail();
        $this->actingAs($teacher->user)->post(route('teacher.messages.reply', $message), ['body' => 'Cô đã nhận tin'])
            ->assertRedirect(route('notifications.index'));
        $this->actingAs($parent)->get(route('student.messages', $a))->assertSee('Cô đã nhận tin');
        $this->actingAs($parent)->get(route('notifications.index'))->assertSee('Con: '.$a->full_name)
            ->assertSee(route('student.messages', $a));
        $other = User::query()->where('role', 'teacher')->whereKeyNot($teacher->user_id)->firstOrFail();
        $this->actingAs($other)->post(route('teacher.messages.reply', $message), ['body' => 'Không phải tôi'])->assertNotFound();

        $this->actingAs($admin)->post(route('admin.parents.unlink', $b))->assertRedirect();
        $this->assertNull($b->fresh()->parent_user_id);
    }
}
