<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AnnouncementType;
use App\Enums\ScoreSource;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Combination;
use App\Models\Goal;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Dữ liệu trang Tổng quan: chọn kỳ, so với kỳ trước, thẻ chỉ số, biểu đồ, bộ lọc.
 * Số kỳ vọng: Toán (8,7,9 / GK 6 / CK 9) = 7.9; Văn (9,9,9 / 9 / 9) = 9.0; (6,6,6 / 6 / 6) = 6.0.
 */
class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODS = 70; // 3 cột thường xuyên mỗi học kỳ

    private School $school;

    private AcademicYear $year;

    private AcademicYear $oldYear;

    private Semester $semester;

    private Semester $oldSemester;

    private Student $student;

    private Subject $math;

    private Subject $literature;

    private DashboardService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DashboardService(new StudentReportService());
        $this->school = School::factory()->create();

        $this->year = $this->academicYear('2026-2027', '2026-09-05', '2027-05-31', true);
        $this->oldYear = $this->academicYear('2025-2026', '2025-09-05', '2026-05-31', false);
        $this->semester = $this->semesterOf($this->year, 1, '2026-09-05', '2027-01-15');
        $this->oldSemester = $this->semesterOf($this->oldYear, 2, '2026-01-25', '2026-05-31');

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'student_code' => 'HS001',
            'full_name' => 'Nguyen Van Binh',
            'date_of_birth' => '2009-01-01',
        ]);
        $this->enroll('12A2', 12, $this->year);
        $this->enroll('11A1', 11, $this->oldYear);

        $this->math = $this->subject('TOAN');
        $this->literature = $this->subject('VAN');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function academicYear(string $name, string $start, string $end, bool $current): AcademicYear
    {
        return AcademicYear::forceCreate([
            'school_id' => $this->school->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'is_current' => $current,
        ]);
    }

    private function semesterOf(AcademicYear $year, int $number, string $start, string $end): Semester
    {
        return Semester::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'number' => $number,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }

    private function enroll(string $className, int $grade, AcademicYear $year): void
    {
        $class = SchoolClass::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'name' => $className,
            'grade_level' => $grade,
        ]);

        ClassStudent::create([
            'class_id' => $class->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $year->id,
        ]);
    }

    private function subject(string $code): Subject
    {
        $subject = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => $code,
            'name' => "Mon {$code}",
            'type' => SubjectType::Scored,
        ]);

        foreach ([11, 12] as $grade) {
            SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => self::PERIODS]);
        }

        return $subject;
    }

    /** @param list<string> $regular điểm đã công bố của một môn trong một kỳ */
    private function fill(Subject $subject, Semester $semester, array $regular, string $midterm, string $final, ScoreStatus $status = ScoreStatus::Published): void
    {
        foreach ($regular as $index => $value) {
            $this->score($subject, $semester, ScoreType::Regular, $index + 1, $value, $status);
        }
        $this->score($subject, $semester, ScoreType::Midterm, 1, $midterm, $status);
        $this->score($subject, $semester, ScoreType::Final, 1, $final, $status);
    }

    private function score(Subject $subject, Semester $semester, ScoreType $type, int $seq, string $value, ScoreStatus $status): void
    {
        Score::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => '2026-10-01',
            'status' => $status,
            'published_at' => $status === ScoreStatus::Published ? now() : null,
        ]);
    }

    // ---------------------------------------------------------------- kiểm tra

    public function test_chua_co_diem_cong_bo_thi_khong_co_du_lieu(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9', ScoreStatus::Draft);

        $d = $this->service->build($this->student);

        $this->assertFalse($d['has_data']);
        $this->assertNull($d['semester']);
        $this->assertSame([], $d['years']);
        $this->assertSame([], $d['terms']);
        $this->assertSame([], $d['trend']['values']);
        $this->assertSame('Nguyen Van Binh', $d['student']['name']);
        $this->assertSame('HS001', $d['student']['code']);
        $this->assertSame('12A2', $d['student']['class']);
        $this->assertSame('NB', $d['student']['initials']);

        foreach ($d['kpis'] as $kpi) {
            $this->assertNull($kpi['value']);
            $this->assertSame('Chưa có dữ liệu', $kpi['note']);
        }
    }

    public function test_xem_hoc_ky_nam_cu_van_hien_lop_dang_hoc(): void
    {
        $this->fill($this->math, $this->oldSemester, ['8', '7', '9'], '6', '9');

        $d = $this->service->build($this->student, $this->oldSemester->id);

        $this->assertSame($this->oldSemester->id, $d['semester']['id']);
        $this->assertSame('12A2', $d['student']['class']);
    }

    public function test_ky_mac_dinh_la_ky_moi_nhat_va_chon_ky_khac_bang_id(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->math, $this->oldSemester, ['8', '7', '9'], '6', '9');
        $emptySemester = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31'); // chưa có điểm

        $this->assertSame($this->semester->id, $this->service->build($this->student)['semester']['id']);
        $this->assertSame($this->oldSemester->id, $this->service->build($this->student, $this->oldSemester->id)['semester']['id']);
        $this->assertSame($this->semester->id, $this->service->build($this->student, $emptySemester->id)['semester']['id']);
        $this->assertSame($this->semester->id, $this->service->build($this->student, 999999)['semester']['id']);
    }

    public function test_the_chi_so_va_so_voi_ky_truoc(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');           // 7.9
        $this->fill($this->literature, $this->semester, ['9', '9', '9'], '9', '9');     // 9.0, chung 8.5
        $this->fill($this->math, $this->oldSemester, ['6', '6', '6'], '6', '6');        // 6.0
        $this->fill($this->literature, $this->oldSemester, ['6', '6', '6'], '6', '6');  // 6.0, chung 6.0

        [$overall, $highest, $lowest] = $this->service->build($this->student)['kpis'];

        $this->assertSame('8.5', $overall['value']);
        $this->assertSame('up', $overall['dir']);
        $this->assertSame('Tăng 2,5 so với học kỳ trước', $overall['note']);

        $this->assertSame('9.0', $highest['value']);
        $this->assertSame('Mon VAN · Tăng 3,0 so với học kỳ trước', $highest['note']);

        $this->assertSame('7.9', $lowest['value']);
        $this->assertSame('Mon TOAN · Tăng 1,9 so với học kỳ trước', $lowest['note']);

        $this->assertSame('Mon VAN', $highest['subject']);
        $this->assertSame('Tăng 3,0 so với học kỳ trước', $highest['change']);
        $this->assertFalse($highest['provisional']);
        $this->assertNull($overall['subject']);
    }

    public function test_ky_dau_tien_khong_co_ky_truoc_va_mot_mon_thi_khong_co_mon_thap_nhat(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');

        [$overall, $highest, $lowest] = $this->service->build($this->student)['kpis'];

        $this->assertSame('7.9', $overall['value']);
        $this->assertNull($overall['dir']);
        $this->assertSame('Chưa có học kỳ trước để so sánh', $overall['note']);
        $this->assertSame('7.9', $highest['value']);
        $this->assertNull($lowest['value']);
        $this->assertSame('Chưa có dữ liệu', $lowest['note']);
    }

    public function test_diem_tam_tinh_duoc_ghi_ro_o_the_chi_so_va_bieu_do(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7'], '6', '9'); // thiếu một cột TX: tạm tính 7.7

        $d = $this->service->build($this->student);

        $this->assertSame('7.7', $d['kpis'][0]['value']);
        $this->assertStringContainsString('tạm tính', $d['kpis'][0]['note']);
        $this->assertTrue($d['semester']['provisional']);
        $this->assertSame([['HK1', 'Lớp 12*']], $d['trend']['labels']);
        $this->assertTrue($d['trend']['has_provisional']);
        $this->assertTrue($d['kpis'][0]['provisional']);
        $this->assertStringNotContainsString('tạm tính', $d['kpis'][0]['change']);
    }

    public function test_xu_huong_gom_moi_ky_co_diem_theo_thoi_gian(): void
    {
        $this->fill($this->math, $this->oldSemester, ['6', '6', '6'], '6', '6');
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');

        $trend = $this->service->build($this->student)['trend'];

        $this->assertSame([['HK2', 'Lớp 11'], ['HK1', 'Lớp 12']], $trend['labels']);
        $this->assertSame([6.0, 7.9], $trend['values']);
        $this->assertNull($trend['goal']);
        $this->assertFalse($trend['has_provisional']);
    }

    public function test_bo_loc_nam_hoc_va_hoc_ky(): void
    {
        $this->travelTo('2027-02-01'); // đang trong học kỳ 2
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31');
        $this->fill($this->math, $this->oldSemester, ['6', '6', '6'], '6', '6');
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->math, $second, ['8', '7', '9'], '6', '9');

        $d = $this->service->build($this->student); // mặc định: học kỳ 2 năm 2026-2027

        $this->assertSame(
            [
                ['label' => '2026-2027', 'semester_id' => $second->id, 'active' => true, 'available' => true],
                ['label' => '2025-2026', 'semester_id' => $this->oldSemester->id, 'active' => false, 'available' => true],
            ],
            $d['years'],
        );
        $this->assertSame(
            [
                ['label' => 'Học kỳ 1', 'semester_id' => $this->semester->id, 'active' => false, 'available' => true],
                ['label' => 'Học kỳ 2', 'semester_id' => $second->id, 'active' => true, 'available' => true],
            ],
            $d['terms'],
        );
    }

    public function test_bo_loc_liet_ke_nam_hoc_va_hoc_ky_chua_co_diem_o_dang_khong_chon_duoc(): void
    {
        $emptyTerm = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31'); // chưa có điểm
        $earlyYear = $this->academicYear('2024-2025', '2024-09-05', '2025-05-31', false);
        $this->enroll('10A1', 10, $earlyYear); // có học nhưng chưa có điểm
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->math, $this->oldSemester, ['6', '6', '6'], '6', '6');

        $d = $this->service->build($this->student);

        $this->assertSame(['2026-2027', '2025-2026', '2024-2025'], array_column($d['years'], 'label'));
        $this->assertSame([true, true, false], array_column($d['years'], 'available'));
        $this->assertNull($d['years'][2]['semester_id']);
        $this->assertSame($this->semester->id, $d['years'][0]['semester_id']);

        $this->assertSame([true, false], array_column($d['terms'], 'available'));
        $this->assertSame($emptyTerm->id, $d['terms'][1]['semester_id']);
        $this->assertFalse($d['terms'][1]['active']);
    }

    public function test_canh_bao_mon_duoi_muc_dat_va_mon_giam_diem(): void
    {
        $this->fill($this->math, $this->oldSemester, ['8', '7', '9'], '6', '9');       // 7.9
        $this->fill($this->literature, $this->oldSemester, ['9', '9', '9'], '9', '9'); // 9.0
        $this->fill($this->math, $this->semester, ['4', '4', '4'], '4', '4');          // 4.0
        $this->fill($this->literature, $this->semester, ['8', '8', '8'], '8', '8');    // 8.0, giảm 1,0

        $alerts = $this->service->build($this->student)['alerts'];

        $this->assertSame(['below_pass', 'declined'], array_column($alerts, 'kind'));
        $this->assertSame(['red', 'amber'], array_column($alerts, 'level'));
        $this->assertSame(['Dưới mức đạt', 'Điểm giảm'], array_column($alerts, 'label'));
        $this->assertSame('Mon TOAN: điểm trung bình 4,0 đang dưới mức đạt, nên ưu tiên ôn lại môn này.', $alerts[0]['message']);
        $this->assertSame('Mon VAN: điểm trung bình giảm 1,0 so với học kỳ trước (9,0 xuống 8,0).', $alerts[1]['message']);
        $this->assertSame($this->math->id, $alerts[0]['subject_id']);
    }

    public function test_khong_co_diem_cong_bo_hoac_diem_tot_thi_khong_co_canh_bao(): void
    {
        $this->assertSame([], $this->service->build($this->student)['alerts']);

        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9'); // 7.9

        $d = $this->service->build($this->student);

        $this->assertTrue($d['has_data']);
        $this->assertSame([], $d['alerts']);
    }

    private function goalOf(?Subject $subject, string $value, ?Semester $semester = null): void
    {
        Goal::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'academic_year_id' => $this->year->id,
            'semester_id' => ($semester ?? $this->semester)->id,
            'subject_id' => $subject?->id,
            'target_value' => $value,
        ]);
    }

    private function chooseCombination(Subject ...$subjects): void
    {
        $combination = Combination::create(['code' => 'A01', 'name' => 'To hop thu']);
        $combination->subjects()->attach(array_map(fn (Subject $s): int => $s->id, $subjects));

        StudentCombination::create([
            'student_id' => $this->student->id,
            'combination_id' => $combination->id,
            'score_source' => ScoreSource::Semester1,
            'academic_year_id' => null,
        ]);
    }

    public function test_muc_tieu_hoc_ky_va_duong_muc_tieu_tren_bieu_do(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9'); // 7.9
        $this->goalOf(null, '8.00');
        $this->goalOf($this->math, '9.00');

        $d = $this->service->build($this->student);

        $this->assertSame(['Điểm trung bình', 'Mon TOAN'], array_column($d['goals'], 'label'));
        $this->assertSame('8.0', $d['goals'][0]['target']);
        $this->assertSame('7.9', $d['goals'][0]['current']);
        $this->assertFalse($d['goals'][0]['reached']);
        $this->assertSame(98, $d['goals'][0]['percent']);
        $this->assertSame('0,1', $d['goals'][0]['remaining']);
        $this->assertSame(87, $d['goals'][1]['percent']);
        $this->assertSame('1,1', $d['goals'][1]['remaining']);
        $this->assertSame(8.0, $d['trend']['goal']);
    }

    public function test_khong_co_muc_tieu_dtb_chung_cua_ky_dang_xem_thi_khong_ve_duong_muc_tieu(): void
    {
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31'); // chưa có điểm
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->goalOf($this->math, '9.00');          // chỉ mục tiêu một môn
        $this->goalOf(null, '9.00', $second);        // mục tiêu của kỳ khác

        $d = $this->service->build($this->student);

        $this->assertCount(1, $d['goals']);
        $this->assertNull($d['trend']['goal']);
    }

    public function test_chua_co_diem_cong_bo_thi_khong_co_muc_tieu(): void
    {
        $this->goalOf(null, '8.00');

        $this->assertSame([], $this->service->build($this->student)['goals']);
    }

    public function test_diem_to_hop_du_mon_co_tong(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');             // 7.9
        $this->fill($this->literature, $this->semester, ['9', '9', '9'], '9', '9');       // 9.0
        $this->chooseCombination($this->math, $this->literature);

        $combo = $this->service->build($this->student)['combinations'][0];

        $this->assertSame('A01', $combo['code']);
        $this->assertSame('Học kỳ 1', $combo['source_label']);
        $this->assertSame('16.9', $combo['total']);
        $this->assertSame('30.0', $combo['max']);
        $this->assertTrue($combo['complete']);
        $this->assertSame(['7.9', '9.0'], array_column($combo['parts'], 'average'));
        $this->assertSame([], $combo['missing']);
    }

    public function test_diem_to_hop_thieu_mon_thi_khong_co_tong(): void
    {
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->chooseCombination($this->math, $this->subject('ANH'));

        $combo = $this->service->build($this->student)['combinations'][0];

        $this->assertNull($combo['total']);
        $this->assertFalse($combo['complete']);
        $this->assertSame(['Mon ANH'], $combo['missing']);
        $this->assertCount(1, $combo['parts']);
    }

    public function test_chua_chon_to_hop_thi_danh_sach_rong(): void
    {
        $this->assertSame([], $this->service->build($this->student)['combinations']);
    }

    private function lessonOn(int $day, int $periodNumber): TimetableEntry
    {
        $user = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
        $room = Room::forceCreate(['school_id' => $this->school->id, 'name' => 'A101']);
        $period = Period::forceCreate([
            'school_id' => $this->school->id,
            'number' => $periodNumber,
            'start_time' => '07:00',
            'end_time' => '07:45',
        ]);

        return TimetableEntry::forceCreate([
            'school_id' => $this->school->id,
            'semester_id' => $this->semester->id,
            'class_id' => SchoolClass::query()->where('name', '12A2')->value('id'),
            'subject_id' => $this->math->id,
            'teacher_id' => $teacher->id,
            'room_id' => $room->id,
            'period_id' => $period->id,
            'day_of_week' => $day,
        ]);
    }

    public function test_lich_hom_nay_co_tiet_hoc_ke_ca_khi_chua_co_diem_cong_bo(): void
    {
        $this->lessonOn(1, 1);

        $d = $this->service->build($this->student, null, Carbon::parse('2026-11-23')); // thứ Hai

        $this->assertFalse($d['has_data']);
        $this->assertCount(1, $d['today']);
        $this->assertSame(1, $d['today'][0]['period']);
        $this->assertSame('07:00', $d['today'][0]['start']);
        $this->assertSame('07:45', $d['today'][0]['end']);
        $this->assertSame('Mon TOAN', $d['today'][0]['subject']);
        $this->assertSame('Giao vien GV001', $d['today'][0]['teacher']);
        $this->assertSame('A101', $d['today'][0]['room']);
        $this->assertSame('normal', $d['today'][0]['status']);
        $this->assertNull($d['today'][0]['status_label']);
    }

    public function test_lich_hom_nay_ap_thay_doi_trong_ngay(): void
    {
        $entry = $this->lessonOn(1, 1);
        TimetableChange::forceCreate([
            'school_id' => $this->school->id,
            'timetable_entry_id' => $entry->id,
            'change_date' => '2026-11-23',
            'type' => 'cancelled',
            'note' => 'Giao vien om',
        ]);

        $lesson = $this->service->build($this->student, null, Carbon::parse('2026-11-23'))['today'][0];

        $this->assertSame('cancelled', $lesson['status']);
        $this->assertSame('Nghỉ', $lesson['status_label']);
        $this->assertSame('Giao vien om', $lesson['note']);
    }

    public function test_chu_nhat_hoac_ngay_khong_co_tiet_thi_lich_rong(): void
    {
        $this->lessonOn(1, 1); // chỉ có tiết thứ Hai

        $this->assertSame([], $this->service->build($this->student, null, Carbon::parse('2026-11-22'))['today']); // Chủ nhật
        $this->assertSame([], $this->service->build($this->student, null, Carbon::parse('2026-11-24'))['today']); // thứ Ba
    }

    public function test_huy_hieu_chuong_bang_0_khi_khong_co_nguoi_dang_nhap(): void
    {
        $this->assertSame(0, $this->service->build($this->student)['notifications']);
    }

    public function test_huy_hieu_chuong_dem_thong_bao_chua_doc_cua_nguoi_dang_nhap(): void
    {
        $viewer = User::factory()->student()->create(['school_id' => $this->school->id]);
        $other = User::factory()->guardian()->create(['school_id' => $this->school->id]);
        $announcements = new AnnouncementService();

        $first = $announcements->createForUsers($this->school->id, null, AnnouncementType::General, 'A', null, null, [$viewer->id, $other->id]);
        $announcements->createForUsers($this->school->id, null, AnnouncementType::General, 'B', null, null, [$viewer->id]);
        $announcements->createForUsers($this->school->id, null, AnnouncementType::General, 'C', null, null, [$other->id]);

        $this->actingAs($viewer);
        $this->assertSame(2, $this->service->build($this->student)['notifications']);

        $announcements->markRead($viewer, $first);
        $this->assertSame(1, $this->service->build($this->student)['notifications']);
    }

    public function test_mac_dinh_lay_hoc_ky_theo_ngay_hom_nay(): void
    {
        $this->travelTo('2027-01-01'); // chưa tới học kỳ 2
        $second = $this->semesterOf($this->year, 2, '2027-01-25', '2027-05-31');
        $this->fill($this->math, $this->semester, ['8', '7', '9'], '6', '9');
        $this->fill($this->math, $second, ['8', '7', '9'], '6', '9');

        $this->assertSame($this->semester->id, $this->service->build($this->student)['semester']['id']);
    }
}
