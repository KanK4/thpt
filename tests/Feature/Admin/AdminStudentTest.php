<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Việc 10: quản trị thêm một học sinh, sửa thông tin, cho nghỉ học / đi học lại, xuất CSV. */
class AdminStudentTest extends TestCase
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
        $this->year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-05-31', 'is_current' => true]);
        $this->class = $this->makeClass('10A1', 10);
    }

    private function makeClass(string $name, int $grade): SchoolClass
    {
        return SchoolClass::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => $name, 'grade_level' => $grade]);
    }

    /** @return array<string, mixed> */
    private function form(array $override = []): array
    {
        return $override + [
            'student_code' => 'S100',
            'full_name' => 'Le Van C',
            'class_id' => $this->class->id,
            'date_of_birth' => '2010-04-20',
            'gender' => 'Nam',
            'phone' => '0912345678',
        ];
    }

    private function addStudent(): Student
    {
        $this->actingAs($this->admin)->post(route('admin.students.manage.store'), $this->form())->assertSessionHasNoErrors();

        return Student::query()->where('student_code', 'S100')->firstOrFail();
    }

    public function test_khach_va_vai_tro_khac_khong_vao_duoc(): void
    {
        $this->get(route('admin.students.manage.index'))->assertRedirect(route('login'));

        foreach (['teacher', 'student', 'guardian'] as $role) {
            $user = User::factory()->passwordChanged()->{$role}()->create(['school_id' => $this->school->id]);
            $this->actingAs($user)->get(route('admin.students.manage.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.students.manage.store'), $this->form())->assertForbidden();
            $this->actingAs($user)->get(route('admin.students.manage.export'))->assertForbidden();
        }
    }

    public function test_them_mot_hoc_sinh_tao_lop_va_hai_tai_khoan(): void
    {
        $student = $this->addStudent();

        $credentials = session('credentials');
        $this->assertSame(['HSS100', 'PHS100'], array_column($credentials, 'username'));
        $this->assertTrue(Hash::check($credentials[0]['password'], $student->user->password));
        $this->assertSame($this->class->id, ClassStudent::query()->where('student_id', $student->id)->value('class_id'));

        $log = ActivityLog::query()->where('action', ActivityAction::StudentCreated->value)->firstOrFail();
        $this->assertStringNotContainsString($credentials[0]['password'], json_encode($log->details));

        $this->actingAs($this->admin)->get(route('admin.students.manage.index'))->assertOk()->assertSee('Le Van C');
        $this->actingAs($this->admin)->get(route('admin.students.manage.edit', $student))->assertOk()->assertSee('10A1');
    }

    public function test_ma_trung_hoac_du_lieu_sai_thi_khong_tao_gi(): void
    {
        $this->addStudent();

        $this->actingAs($this->admin)->post(route('admin.students.manage.store'), $this->form(['full_name' => 'Trung ma']))
            ->assertSessionHasErrors('student_code');
        $this->actingAs($this->admin)->post(route('admin.students.manage.store'), $this->form(['student_code' => 'S101', 'date_of_birth' => '2099-01-01']))
            ->assertSessionHasErrors('date_of_birth');
        $this->actingAs($this->admin)->post(route('admin.students.manage.store'), $this->form(['student_code' => 'S102', 'class_id' => 999999]))
            ->assertSessionHasErrors('class_id');

        $this->assertSame(1, Student::query()->count());
    }

    public function test_sua_thong_tin_doi_ten_ca_hai_tai_khoan(): void
    {
        $student = $this->addStudent();

        $this->actingAs($this->admin)->post(route('admin.students.manage.update', $student), [
            'full_name' => 'Le  Van   D', 'date_of_birth' => '2010-04-21', 'gender' => '', 'phone' => '', 'student_code' => 'DOI',
        ])->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('Le Van D', $student->full_name);
        $this->assertSame('S100', $student->student_code);
        $this->assertNull($student->phone);
        $this->assertSame('Le Van D', $student->user->full_name);
        $this->assertSame('Phụ huynh Le Van D', $student->parentUser->full_name);
    }

    public function test_cho_nghi_hoc_roi_di_hoc_lai(): void
    {
        $student = $this->addStudent();

        $this->actingAs($this->admin)->post(route('admin.students.manage.withdraw', $student), ['status' => 'transferred'])
            ->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame(StudentStatus::Transferred, $student->status);
        $this->assertFalse($student->user->is_active);
        $this->assertFalse($student->parentUser->is_active);
        $this->assertNotNull(ClassStudent::query()->where('student_id', $student->id)->value('left_at'));
        $this->actingAs($this->admin)->get(route('admin.students.manage.edit', $student))->assertOk(); // dùng hết thông báo flash
        $this->actingAs($this->admin)->get(route('admin.students.manage.index'))->assertDontSee('Le Van C');
        $this->actingAs($this->admin)->get(route('admin.students.manage.index', ['tt' => 'transferred']))->assertSee('Le Van C');

        $other = $this->makeClass('11A1', 11);
        $this->actingAs($this->admin)->post(route('admin.students.manage.restore', $student), ['class_id' => $other->id])
            ->assertSessionHasErrors('class_id');

        $same = $this->makeClass('10A2', 10);
        $this->actingAs($this->admin)->post(route('admin.students.manage.restore', $student), ['class_id' => $same->id])
            ->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame(StudentStatus::Active, $student->status);
        $this->assertTrue($student->user->fresh()->is_active);
        $membership = ClassStudent::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame($same->id, $membership->class_id);
        $this->assertNull($membership->left_at);
    }

    public function test_trang_thai_nghi_hoc_la_bi_tu_choi(): void
    {
        $student = $this->addStudent();

        foreach (['graduated', 'active', 'la'] as $status) {
            $this->actingAs($this->admin)->post(route('admin.students.manage.withdraw', $student), ['status' => $status])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(StudentStatus::Active, $student->fresh()->status);
    }

    public function test_khong_dung_duoc_hoc_sinh_truong_khac(): void
    {
        $other = School::factory()->create();
        $foreign = Student::create(['school_id' => $other->id, 'student_code' => 'X1', 'full_name' => 'Truong khac', 'date_of_birth' => '2010-01-01']);

        $this->actingAs($this->admin)->get(route('admin.students.manage.edit', $foreign))->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.students.manage.withdraw', $foreign), ['status' => 'dropped'])->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.students.manage.index'))->assertDontSee('Truong khac');
    }

    public function test_xuat_csv_theo_bo_loc_va_chan_cong_thuc(): void
    {
        $this->addStudent();
        Student::create(['school_id' => $this->school->id, 'student_code' => 'S200', 'full_name' => '=1+1', 'date_of_birth' => '2010-01-01']);

        $csv = $this->actingAs($this->admin)->get(route('admin.students.manage.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('ma_hoc_sinh,ho_ten', $csv);
        $this->assertStringContainsString('10A1', $csv);
        $this->assertStringContainsString("'=1+1", $csv);

        $filtered = $this->actingAs($this->admin)->get(route('admin.students.manage.export', ['lop' => $this->class->id]))->streamedContent();
        $this->assertStringNotContainsString('S200', $filtered);
    }

    public function test_hoc_sinh_nghi_hoc_khong_con_trong_bang_nhap_diem(): void
    {
        $student = $this->addStudent();
        $subject = \App\Models\Subject::create(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toan', 'type' => 'score']);
        $teacherUser = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = \App\Models\Teacher::create(['school_id' => $this->school->id, 'user_id' => $teacherUser->id, 'teacher_code' => 'T1', 'full_name' => 'GV Toan']);
        \App\Models\TeachingAssignment::create(['school_id' => $this->school->id, 'class_id' => $this->class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
        $semester = \App\Models\Semester::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'number' => 1, 'start_date' => '2026-09-01', 'end_date' => '2027-01-15']);
        $assignment = \App\Models\TeachingAssignment::query()->firstOrFail();

        $url = route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $semester->id]);
        $this->actingAs($teacherUser)->get($url)->assertOk()->assertSee('Le Van C');

        $this->actingAs($this->admin)->post(route('admin.students.manage.withdraw', $student), ['status' => 'dropped']);

        $this->actingAs($this->admin)->get(route('admin.students.manage.index'))->assertOk(); // dùng hết thông báo flash
        $this->actingAs($teacherUser)->get($url)->assertOk()->assertDontSee('Le Van C');
    }
}
