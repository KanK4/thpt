<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Việc 5: quản trị xếp, nhập, sao chép thời khóa biểu lớp.
 */
class AdminTimetableClassTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private Semester $hk1;

    private Semester $hk2;

    private SchoolClass $a1;

    private SchoolClass $a2;

    private Subject $toan;

    private Subject $van;

    private Teacher $gv1;

    private Teacher $gv2;

    private Period $t1;

    private Period $t2;

    private Room $p101;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
        $year = AcademicYear::forceCreate(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);
        $this->hk1 = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1, 'start_date' => '2026-09-05', 'end_date' => '2027-01-15']);
        $this->hk2 = Semester::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 2, 'start_date' => '2027-01-16', 'end_date' => '2027-05-31']);
        $this->a1 = SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A1', 'grade_level' => 12]);
        $this->a2 = SchoolClass::forceCreate(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => '12A2', 'grade_level' => 12]);
        $this->toan = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'TOAN', 'name' => 'Toán']);
        $this->van = Subject::forceCreate(['school_id' => $this->school->id, 'code' => 'VAN', 'name' => 'Ngữ văn']);
        $this->gv1 = $this->teacher('0123');
        $this->gv2 = $this->teacher('0124');
        $this->t1 = Period::forceCreate(['school_id' => $this->school->id, 'number' => 1, 'start_time' => '07:00', 'end_time' => '07:45']);
        $this->t2 = Period::forceCreate(['school_id' => $this->school->id, 'number' => 2, 'start_time' => '07:50', 'end_time' => '08:35']);
        $this->p101 = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'P101']);
    }

    private function teacher(string $code): Teacher
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);

        return Teacher::create(['school_id' => $this->school->id, 'user_id' => $user->id, 'teacher_code' => $code, 'full_name' => 'Giao vien '.$code]);
    }

    private function assign(SchoolClass $class, Subject $subject, Teacher $teacher): TeachingAssignment
    {
        return TeachingAssignment::forceCreate(['school_id' => $this->school->id, 'class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id]);
    }

    private function slot(array $override = []): array
    {
        return $override + ['hk' => $this->hk1->id, 'lop' => $this->a1->id, 'tiet' => $this->t1->id, 'thu' => 1];
    }

    private function entries(): int
    {
        return TimetableEntry::query()->count();
    }

    public function test_chi_quan_tri_vao_duoc(): void
    {
        $this->get(route('admin.timetable.classes.index'))->assertRedirect(route('login'));
        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $this->actingAs($teacher)->get(route('admin.timetable.classes.index'))->assertForbidden();
        $this->actingAs($teacher)->post(route('admin.timetable.classes.save'), $this->slot())->assertForbidden();
    }

    public function test_trang_luoi_hien_lop_va_tiet(): void
    {
        $this->assign($this->a1, $this->toan, $this->gv1);
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a1->id, 'subject_id' => $this->toan->id, 'teacher_id' => $this->gv1->id, 'period_id' => $this->t1->id, 'day_of_week' => 1]);

        $this->actingAs($this->admin)
            ->get(route('admin.timetable.classes.index', ['hk' => $this->hk1->id, 'lop' => $this->a1->id]))
            ->assertOk()->assertSee('12A1')->assertSee('Toán')->assertSee('Giao vien 0123')->assertSee('Thứ Hai');
    }

    public function test_xep_tiet_moi_va_ghi_nhat_ky(): void
    {
        $a = $this->assign($this->a1, $this->toan, $this->gv1);

        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $a->id, 'room_id' => $this->p101->id]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $e = TimetableEntry::query()->firstOrFail();
        $this->assertSame([$this->toan->id, $this->gv1->id, $this->p101->id], [$e->subject_id, $e->teacher_id, $e->room_id]);
        $this->assertSame(1, ActivityLog::query()->where('action', 'timetable.slot_set')->count());
    }

    public function test_xep_de_len_tiet_co_san_thi_thay_the(): void
    {
        $toan = $this->assign($this->a1, $this->toan, $this->gv1);
        $van = $this->assign($this->a1, $this->van, $this->gv2);

        $this->actingAs($this->admin)->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $toan->id]));
        $this->actingAs($this->admin)->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $van->id]));

        $this->assertSame(1, $this->entries());
        $this->assertSame($this->van->id, TimetableEntry::query()->firstOrFail()->subject_id);
    }

    public function test_chan_trung_giao_vien_o_lop_khac(): void
    {
        $a1 = $this->assign($this->a1, $this->toan, $this->gv1);
        $a2 = $this->assign($this->a2, $this->toan, $this->gv1);

        $this->actingAs($this->admin)->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $a1->id]));
        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.save'), $this->slot(['lop' => $this->a2->id, 'assignment_id' => $a2->id]))
            ->assertSessionHasErrors('slot');

        $this->assertSame(1, $this->entries());
    }

    public function test_chan_trung_phong_o_lop_khac(): void
    {
        $a1 = $this->assign($this->a1, $this->toan, $this->gv1);
        $a2 = $this->assign($this->a2, $this->van, $this->gv2);

        $this->actingAs($this->admin)->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $a1->id, 'room_id' => $this->p101->id]));
        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.save'), $this->slot(['lop' => $this->a2->id, 'assignment_id' => $a2->id, 'room_id' => $this->p101->id]))
            ->assertSessionHasErrors('slot');

        $this->assertSame(1, $this->entries());
    }

    public function test_khong_xep_duoc_phan_cong_cua_lop_khac(): void
    {
        $other = $this->assign($this->a2, $this->toan, $this->gv1);

        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $other->id]))
            ->assertSessionHasErrors('slot');

        $this->assertSame(0, $this->entries());
    }

    public function test_bo_tiet(): void
    {
        $a = $this->assign($this->a1, $this->toan, $this->gv1);
        $this->actingAs($this->admin)->post(route('admin.timetable.classes.save'), $this->slot(['assignment_id' => $a->id]));

        $this->actingAs($this->admin)->delete(route('admin.timetable.classes.clear'), $this->slot())->assertRedirect();

        $this->assertSame(0, $this->entries());
        $this->assertSame(1, ActivityLog::query()->where('action', 'timetable.slot_cleared')->count());
    }

    public function test_sao_chep_giua_hoc_ky_chi_chep_lop_chua_co_tiet(): void
    {
        foreach ([[$this->a1, 1], [$this->a2, 2]] as [$class, $day]) {
            TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $class->id, 'subject_id' => $this->toan->id, 'teacher_id' => $class->id === $this->a1->id ? $this->gv1->id : $this->gv2->id, 'period_id' => $this->t1->id, 'day_of_week' => $day]);
        }
        // 12A2 đã có tiết ở học kỳ 2 nên phải được giữ nguyên
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk2->id, 'class_id' => $this->a2->id, 'subject_id' => $this->van->id, 'teacher_id' => $this->gv2->id, 'period_id' => $this->t2->id, 'day_of_week' => 3]);

        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.copy'), ['from' => $this->hk1->id, 'to' => $this->hk2->id, 'scope' => 'all'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, TimetableEntry::query()->where('semester_id', $this->hk2->id)->where('class_id', $this->a1->id)->count());
        $this->assertSame(1, TimetableEntry::query()->where('semester_id', $this->hk2->id)->where('class_id', $this->a2->id)->count());
        $this->assertSame($this->van->id, TimetableEntry::query()->where('semester_id', $this->hk2->id)->where('class_id', $this->a2->id)->value('subject_id'));
    }

    public function test_sao_chep_cung_hoc_ky_bi_tu_choi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.copy'), ['from' => $this->hk1->id, 'to' => $this->hk1->id, 'scope' => 'all'])
            ->assertSessionHasErrors('to');
    }

    public function test_xuat_csv_co_dong_tieu_de_va_du_lieu(): void
    {
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a1->id, 'subject_id' => $this->toan->id, 'teacher_id' => $this->gv1->id, 'room_id' => $this->p101->id, 'period_id' => $this->t1->id, 'day_of_week' => 1]);

        $csv = $this->actingAs($this->admin)->get(route('admin.timetable.classes.export', ['hk' => $this->hk1->id]))->assertOk()->streamedContent();

        $this->assertStringContainsString('lop,thu,tiet,mon,ma_gv,phong', $csv);
        $this->assertStringContainsString('12A1,2,1,TOAN,0123,P101', $csv);
    }

    private function csv(string $body): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('tkb.csv', "lop,thu,tiet,mon,ma_gv,phong\n".$body);
    }

    public function test_nhap_csv_xem_truoc_roi_xac_nhan_thay_the_lop(): void
    {
        $this->assign($this->a1, $this->toan, $this->gv1);
        $this->assign($this->a1, $this->van, $this->gv2);
        // tiết cũ của 12A1 sẽ bị thay; tiết của 12A2 giữ nguyên
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a1->id, 'subject_id' => $this->van->id, 'teacher_id' => $this->gv2->id, 'period_id' => $this->t2->id, 'day_of_week' => 5]);
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a2->id, 'subject_id' => $this->van->id, 'teacher_id' => $this->gv2->id, 'period_id' => $this->t1->id, 'day_of_week' => 4]);

        $response = $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.preview'), [
            'hk' => $this->hk1->id,
            'file' => $this->csv("12A1,2,1,TOAN,0123,P101\n12A1,2,2,Ngữ văn,0124,\n"),
        ])->assertOk()->assertSee('Hợp lệ');

        $this->assertSame(2, TimetableEntry::query()->count(), 'xem trước chưa được ghi gì');

        $token = $response->viewData('preview')['token'];
        $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.confirm'), ['token' => $token])->assertRedirect();

        $this->assertSame(2, TimetableEntry::query()->where('class_id', $this->a1->id)->count());
        $this->assertSame(0, TimetableEntry::query()->where('class_id', $this->a1->id)->where('day_of_week', 5)->count());
        $this->assertSame(1, TimetableEntry::query()->where('class_id', $this->a2->id)->count());
        $this->assertSame(1, ActivityLog::query()->where('action', 'timetable.imported')->count());
    }

    public function test_nhap_csv_co_loi_thi_khong_cho_xac_nhan(): void
    {
        $this->assign($this->a1, $this->toan, $this->gv1);

        $response = $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.preview'), [
            'hk' => $this->hk1->id,
            'file' => $this->csv("KHONGCO,2,1,TOAN,0123,\n12A1,9,1,TOAN,0123,\n12A1,2,1,VAN,0123,\n"),
        ])->assertOk();

        $preview = $response->viewData('preview');
        $this->assertNull($preview['token']);
        $this->assertGreaterThanOrEqual(3, count($preview['errors']));
        $this->assertSame(0, $this->entries());
    }

    public function test_nhap_csv_bao_trung_giao_vien_trong_tep_va_voi_lop_ngoai_tep(): void
    {
        $this->assign($this->a1, $this->toan, $this->gv1);
        $this->assign($this->a2, $this->van, $this->gv1);

        // Trùng ngay trong tệp
        $inFile = $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.preview'), [
            'hk' => $this->hk1->id, 'file' => $this->csv("12A1,2,1,TOAN,0123,\n12A2,2,1,VAN,0123,\n"),
        ])->viewData('preview');
        $this->assertNotEmpty($inFile['errors']);

        // Trùng với lớp 12A2 đang có sẵn nhưng không nằm trong tệp
        TimetableEntry::create(['school_id' => $this->school->id, 'semester_id' => $this->hk1->id, 'class_id' => $this->a2->id, 'subject_id' => $this->van->id, 'teacher_id' => $this->gv1->id, 'period_id' => $this->t1->id, 'day_of_week' => 1]);
        $outside = $this->actingAs($this->admin)->post(route('admin.timetable.classes.import.preview'), [
            'hk' => $this->hk1->id, 'file' => $this->csv("12A1,2,1,TOAN,0123,\n"),
        ])->viewData('preview');
        $this->assertNotEmpty($outside['errors']);
        $this->assertNull($outside['token']);
    }

    public function test_xac_nhan_voi_ma_het_han_hoac_sai_bi_tu_choi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.timetable.classes.import.confirm'), ['token' => 'khong-ton-tai'])
            ->assertRedirect(route('admin.timetable.classes.import'))
            ->assertSessionHasErrors('file');
    }

    public function test_tai_tep_mau(): void
    {
        $csv = $this->actingAs($this->admin)->get(route('admin.timetable.classes.import.template'))->assertOk()->streamedContent();
        $this->assertStringContainsString('lop,thu,tiet,mon,ma_gv,phong', $csv);
    }
}
