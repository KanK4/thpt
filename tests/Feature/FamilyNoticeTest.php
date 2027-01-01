<?php

namespace Tests\Feature;

use App\Services\Timetable\TimetableCsvImporter;
use App\Services\Subject\SubjectCommentService;
use App\Services\Homeroom\HomeroomCommentService;
use App\Models\ConductRating;
use App\Enums\ConductLevel;
use App\Enums\HomeworkKind;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Announcement;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Attendance\LeaveRequestService;
use App\Services\Homework\HomeworkNoticeService;
use App\Services\Students\StudentAdminService;
use App\Services\Timetable\TimetableChangeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dữ liệu đổi thì gia đình phải được báo. */
class FamilyNoticeTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->student = Student::query()->whereNotNull('parent_user_id')->whereNotNull('user_id')->orderBy('student_code')->firstOrFail();
        $this->class = SchoolClass::query()->findOrFail($this->student->classStudents()->whereNull('left_at')->latest('academic_year_id')->value('class_id'));
    }

    private function titles(int $userId, string $like): int
    {
        return Announcement::query()->where('title', 'like', $like)
            ->whereHas('recipients', fn ($q) => $q->where('user_id', $userId))->count();
    }

    public function test_sua_va_xoa_bao_lich_deu_bao_lai(): void
    {
        $assignment = TeachingAssignment::query()->where('class_id', $this->class->id)->with('teacher.user')->firstOrFail();
        $teacher = $assignment->teacher->user;
        $service = app(HomeworkNoticeService::class);
        $kind = HomeworkKind::cases()[0];
        $homework = $service->create($teacher, $assignment, $kind, 'Bài 1', today()->addDays(3), null, null);

        $service->update($teacher, $homework, $kind, 'Bài 1', today()->addDays(3), null, null);
        $this->assertSame(0, $this->titles($this->student->parent_user_id, 'Đổi lịch:%'));

        $service->update($teacher, $homework, $kind, 'Bài 2', today()->addDays(5), null, null);
        $service->delete($teacher, $homework);

        foreach ([$this->student->user_id, $this->student->parent_user_id] as $userId) {
            $this->assertSame(1, $this->titles($userId, 'Đổi lịch:%'));
            $this->assertSame(1, $this->titles($userId, 'Hủy lịch:%'));
        }
    }

    public function test_gui_va_rut_don_bao_hoc_sinh_va_giao_vien(): void
    {
        LeaveRequest::query()->where('student_id', $this->student->id)->delete();
        $service = app(LeaveRequestService::class);
        $parent = $this->student->parentUser;

        $leave = $service->submit($parent, $this->student, today()->addDays(3), today()->addDays(3), 'Con ốm');
        $service->cancel($parent, $this->student, $leave);

        $this->assertSame(1, $this->titles($this->student->user_id, 'Đơn xin nghỉ: đã gửi'));
        $this->assertSame(1, $this->titles($this->student->user_id, 'Đơn xin nghỉ: đã rút'));
        $this->assertSame(1, $this->titles($this->class->homeroomTeacher->user_id, 'Đơn xin nghỉ đã rút%'));
    }

    public function test_xep_lai_thoi_khoa_bieu_chi_giu_mot_thong_bao_moi_ngay(): void
    {
        $semester = Semester::query()->findOrFail(TimetableEntry::query()->where('class_id', $this->class->id)->value('semester_id'));
        $semester->update(['start_date' => today()->subMonth(), 'end_date' => today()->addMonth()]);
        $admin = User::query()->where('role', Role::Admin->value)->firstOrFail();
        $service = app(TimetableChangeService::class);

        $service->notifyWeekly($admin, $semester, [$this->class->id]);
        $service->notifyWeekly($admin, $semester, [$this->class->id]);

        $this->assertSame(1, $this->titles($this->student->parent_user_id, 'Thời khóa biểu lớp%'));
    }

    public function test_phu_huynh_mac_dinh_vao_con_dang_hoc(): void
    {
        $other = Student::query()->whereKeyNot($this->student->id)->whereNotNull('parent_user_id')->orderBy('student_code')->firstOrFail();
        $other->update(['parent_user_id' => $this->student->parent_user_id]);
        $admin = User::query()->where('role', Role::Admin->value)->firstOrFail();

        app(StudentAdminService::class)->withdraw($admin, $this->student, StudentStatus::Transferred);

        $this->actingAs($this->student->parentUser->fresh())->get('/')->assertRedirect(route('student.dashboard', $other));
    }

    private function forStudent(string $title): int
    {
        return Announcement::query()->where('student_id', $this->student->id)->where('title', 'like', $title)
            ->whereHas('recipients', fn ($q) => $q->where('user_id', $this->student->parent_user_id))->count();
    }

    public function test_chuyen_lop_bao_gia_dinh(): void
    {
        $admin = User::query()->where('role', Role::Admin->value)->firstOrFail();
        $target = SchoolClass::query()->create(['school_id' => $this->class->school_id, 'academic_year_id' => $this->class->academic_year_id,
            'grade_level' => $this->class->grade_level, 'name' => 'ZZ9']);

        $this->actingAs($admin)->post(route('admin.classes.transfer', $this->class), ['students' => [$this->student->id], 'to' => $target->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->forStudent('Chuyển lớp: sang ZZ9'));
    }

    public function test_sua_nhan_xet_da_chot_va_nhan_xet_mon_deu_bao(): void
    {
        $semester = Semester::query()->where('academic_year_id', $this->class->academic_year_id)->orderByDesc('number')->firstOrFail();
        $teacher = $this->class->homeroomTeacher->user;
        ConductRating::query()->where('student_id', $this->student->id)->where('semester_id', $semester->id)->delete();
        $homeroom = app(HomeroomCommentService::class);

        // Chưa chốt: gia đình chưa thấy nên chưa báo.
        $homeroom->save($teacher, $this->class, $semester, [$this->student->id => 'Bản nháp']);
        $this->assertSame(0, $this->forStudent('Đã cập nhật nhận xét học kỳ%'));

        ConductRating::query()->forceCreate(['school_id' => $this->class->school_id, 'student_id' => $this->student->id,
            'semester_id' => $semester->id, 'level' => ConductLevel::cases()[0], 'rated_by' => $teacher->id, 'published_at' => now()]);
        $homeroom->save($teacher, $this->class, $semester, [$this->student->id => 'Bản đã sửa']);
        $homeroom->save($teacher, $this->class, $semester, [$this->student->id => 'Sửa lần nữa']);
        $this->assertSame(1, $this->forStudent('Đã cập nhật nhận xét học kỳ%'));

        $assignment = TeachingAssignment::query()->where('class_id', $this->class->id)->with('teacher.user')->firstOrFail();
        app(SubjectCommentService::class)->save($assignment->teacher->user, $assignment, $semester, [$this->student->id => 'Có tiến bộ rõ']);
        $this->assertSame(1, $this->forStudent('Đã cập nhật nhận xét môn%'));
    }

    public function test_nhap_thoi_khoa_bieu_y_het_thi_khong_bao(): void
    {
        $admin = User::query()->where('role', Role::Admin->value)->firstOrFail();
        $semester = Semester::query()->findOrFail(TimetableEntry::query()->where('class_id', $this->class->id)->value('semester_id'));
        $semester->update(['start_date' => today()->subMonth(), 'end_date' => today()->addMonth()]);
        $rows = TimetableEntry::query()->where('semester_id', $semester->id)->where('class_id', $this->class->id)->get()
            ->map(fn (TimetableEntry $e): array => ['class_id' => $e->class_id, 'subject_id' => $e->subject_id, 'teacher_id' => $e->teacher_id,
                'room_id' => $e->room_id, 'period_id' => $e->period_id, 'day' => $e->day_of_week])->all();
        $importer = app(TimetableCsvImporter::class);

        $importer->apply($admin, $admin->school, $semester, $rows);
        $this->assertSame(0, $this->titles($this->student->parent_user_id, 'Thời khóa biểu lớp%'));

        array_pop($rows);
        $importer->apply($admin, $admin->school, $semester, $rows);
        $this->assertSame(1, $this->titles($this->student->parent_user_id, 'Thời khóa biểu lớp%'));
    }
}
