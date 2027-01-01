<?php

namespace Tests\Feature;

use App\Enums\AnnouncementType;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Accounts\AccountService;
use App\Services\Announcements\AnnouncementService;
use App\Services\Attendance\LeaveRequestService;
use App\Services\Homeroom\AttendanceService;
use App\Services\Students\StudentAdminService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentGuardianFixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $a;

    private Student $b;

    private SchoolClass $class;

    /** Hai con cùng lớp, chung một tài khoản phụ huynh. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('role', Role::Admin->value)->firstOrFail();
        $this->a = Student::query()->whereNotNull('parent_user_id')->orderBy('student_code')->firstOrFail();
        $this->class = SchoolClass::query()->findOrFail($this->a->classStudents()->whereNull('left_at')->latest('academic_year_id')->value('class_id'));
        $this->b = Student::query()->whereKeyNot($this->a->id)
            ->whereHas('classStudents', fn ($q) => $q->where('class_id', $this->class->id)->whereNull('left_at'))->firstOrFail();
        $this->b->update(['parent_user_id' => $this->a->parent_user_id]);
    }

    private function notice(?int $studentId): Announcement
    {
        return app(AnnouncementService::class)->createForUsers($this->a->school_id, $this->admin->id, AnnouncementType::GradesPublished,
            'Tin thử', 'x', $this->class->id, [$this->a->parent_user_id], $studentId);
    }

    public function test_go_lien_ket_thi_mat_thong_bao_rieng_cua_em_do(): void
    {
        $private = $this->notice($this->b->id);
        $shared = $this->notice(null);

        app(AccountService::class)->unlinkParent($this->admin, $this->admin->school, $this->b->fresh());

        $this->assertDatabaseMissing('announcement_recipients', ['announcement_id' => $private->id]);
        // Con còn lại vẫn học lớp đó nên thông báo lớp được giữ.
        $this->assertDatabaseHas('announcement_recipients', ['announcement_id' => $shared->id]);
    }

    public function test_mot_con_nghi_hoc_khong_khoa_phu_huynh_con_con_khac(): void
    {
        $service = app(StudentAdminService::class);

        $service->withdraw($this->admin, $this->b, StudentStatus::Transferred);
        $this->assertTrue($this->a->parentUser->fresh()->is_active);

        $service->withdraw($this->admin, $this->a, StudentStatus::Dropped);
        $this->assertFalse($this->a->parentUser->fresh()->is_active);
    }

    public function test_hoc_lai_khong_mo_tai_khoan_bi_khoa_tay(): void
    {
        $parent = $this->a->parentUser;
        app(AccountService::class)->setActive($this->admin, $parent, false);
        $service = app(StudentAdminService::class);
        $service->withdraw($this->admin, $this->b, StudentStatus::Transferred);

        $service->restore($this->admin, $this->b->fresh(), $this->class->id);

        $this->assertFalse($parent->fresh()->is_active);
    }

    public function test_sua_diem_danh_va_duyet_don_cap_nhat_thong_bao_vang(): void
    {
        $teacher = $this->class->homeroomTeacher->user;
        $attendance = app(AttendanceService::class);
        for ($day = today(); ! $attendance->isLessonDay($this->class, $day); $day = $day->subDay()) {
        }
        LeaveRequest::query()->where('student_id', $this->a->id)->delete();
        $attendance->save($teacher, $this->class, $day, []);
        $notices = fn (): int => Announcement::query()->where('student_id', $this->a->id)
            ->where('title', 'Con vắng không phép ngày '.$day->format('d/m/Y'))->count();
        $absent = [$this->a->id => ['status' => 'unexcused']];

        $attendance->save($teacher, $this->class, $day, $absent);
        $attendance->save($teacher, $this->class, $day, []);
        $this->assertSame(0, $notices());

        $attendance->save($teacher, $this->class, $day, $absent);
        $this->assertSame(1, $notices());

        $leaves = app(LeaveRequestService::class);
        $leaves->decide($teacher, $leaves->submit($this->a->parentUser, $this->a, $day, $day, 'Con ốm'), true);

        $row = Attendance::query()->where('student_id', $this->a->id)->whereDate('attendance_date', $day)->firstOrFail();
        $this->assertSame('excused', $row->status->value);
        $this->assertSame(0, $notices());
    }

    public function test_thong_bao_lop_gan_ten_ca_hai_con(): void
    {
        $id = $this->notice(null)->id;

        $response = $this->actingAs($this->a->parentUser)->get(route('notifications.index'));

        $this->assertCount(2, $response->viewData('childFor')[$id]);
        $response->assertSee(route('student.scores', $this->a))->assertSee(route('student.scores', $this->b));
    }
}
