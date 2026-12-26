<?php

namespace Tests\Feature\Homeroom;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\ParentContactService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Danh sách liên lạc phụ huynh của GVCN (ưu tiên 5c). */
class HomeroomContactsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private SchoolClass $class;

    private User $teacherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);

        [$this->teacherUser, $teacher] = $this->teacher('GV001');
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    /** @return array{0: User, 1: Teacher} */
    private function teacher(string $code): array
    {
        $user = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $user->id,
            'teacher_code' => $code, 'full_name' => "Giao vien {$code}",
        ]);

        return [$user, $teacher];
    }

    private function guardian(string $name, ?string $lastLogin, bool $active = true): User
    {
        $user = User::factory()->passwordChanged()->guardian()->create([
            'school_id' => $this->school->id, 'full_name' => $name, 'username' => 'PH'.substr(md5($name), 0, 6), 'is_active' => $active,
        ]);
        $user->forceFill(['last_login_at' => $lastLogin])->save();

        return $user;
    }

    private function student(string $code, ?User $parent = null, ?string $phone = null, bool $left = false, ?string $name = null): Student
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => $code, 'parent_user_id' => $parent?->id,
            'full_name' => $name ?? "Hoc sinh {$code}", 'date_of_birth' => '2009-01-01', 'phone' => $phone,
        ]);

        $row = ['class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $this->class->academic_year_id];
        $left ? ClassStudent::forceCreate($row + ['left_at' => '2026-10-01']) : ClassStudent::create($row);

        return $student;
    }

    private function url(): string
    {
        return route('teacher.homeroom.contacts', $this->class);
    }

    private function csvUrl(): string
    {
        return route('teacher.homeroom.contacts.export', $this->class);
    }

    public function test_trang_hien_hoc_sinh_phu_huynh_sdt_va_dem_dung(): void
    {
        $this->student('HS001', $this->guardian('Phu huynh Mot', '2026-12-18 08:30:00'), '0912345678');
        $this->student('HS002', $this->guardian('Phu huynh Hai', null));
        $this->student('HS003');

        $response = $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertViewIs('teacher.homeroom.contacts')
            ->assertSee('Liên lạc phụ huynh lớp 12A1')
            ->assertSee('Hoc sinh HS001')
            ->assertSee('Phu huynh Mot')
            ->assertSee('0912345678')
            ->assertSee('18/12/2026 08:30')
            ->assertSee('Phu huynh Hai')
            ->assertSee('Chưa đăng nhập')
            ->assertSee('Hoc sinh HS003')
            ->assertSee('Chưa có tài khoản');

        $this->assertSame(
            ['total' => 3, 'with_account' => 2, 'without_account' => 1, 'never_logged' => 1],
            $response->viewData('summary'),
        );
    }

    public function test_khong_hien_hoc_sinh_da_roi_lop(): void
    {
        $this->student('HS001');
        $this->student('HS002', $this->guardian('Phu huynh Bi Mat', null), null, true);

        $this->actingAs($this->teacherUser)->get($this->url())
            ->assertOk()
            ->assertSee('Hoc sinh HS001')
            ->assertDontSee('Hoc sinh HS002')
            ->assertDontSee('Phu huynh Bi Mat');
    }

    public function test_tai_khoan_bi_khoa_duoc_ghi_ro(): void
    {
        $this->student('HS001', $this->guardian('Phu huynh Khoa', '2026-12-01 07:00:00', false));

        $this->actingAs($this->teacherUser)->get($this->url())->assertOk()->assertSee('Đang bị khóa');
    }

    public function test_tai_csv_co_bom_tieu_de_va_ghi_chu(): void
    {
        $this->student('HS001', $this->guardian('Phu huynh Mot', '2026-12-18 08:30:00'), '0912345678');
        $this->student('HS002', $this->guardian('Phu huynh Hai', null));
        $this->student('HS003');

        $response = $this->actingAs($this->teacherUser)->get($this->csvUrl())->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('lien-lac-phu-huynh-12a1.csv', (string) $response->headers->get('Content-Disposition'));

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('"Mã học sinh","Họ và tên học sinh","Họ tên phụ huynh"', $body);
        $this->assertStringContainsString('0912345678', $body);
        $this->assertStringContainsString('18/12/2026 08:30', $body);
        $this->assertStringContainsString('Phụ huynh chưa đăng nhập lần nào', $body);
        $this->assertStringContainsString('Chưa có tài khoản phụ huynh', $body);
    }

    public function test_service_chong_csv_injection(): void
    {
        $service = new ParentContactService();

        $rows = [[
            'student' => (object) ['student_code' => '=HS1', 'full_name' => '@Nguyen'],
            'parent_name' => '+Phu huynh',
            'parent_username' => '-PH1',
            'parent_active' => true,
            'phone' => '+84912345678',
            'last_login' => null,
        ]];

        $lines = $service->csvRows($rows);

        $this->assertSame('Mã học sinh', $lines[0][0]);
        $this->assertSame(["'=HS1", "'@Nguyen", "'+Phu huynh", "'-PH1", "'+84912345678", '', 'Phụ huynh chưa đăng nhập lần nào', ''], $lines[1]);
    }

    public function test_dashboard_co_nut_lien_lac(): void
    {
        $this->student('HS001');

        $this->actingAs($this->teacherUser)
            ->get(route('teacher.homeroom.show', $this->class))
            ->assertOk()
            ->assertSee('href="'.$this->url().'"', false)
            ->assertSee('Liên lạc phụ huynh');
    }

    public function test_giao_vien_khac_vai_tro_khac_bi_403_khach_ve_dang_nhap(): void
    {
        $this->student('HS001', $this->guardian('Phu huynh Mot', null));
        [$other] = $this->teacher('GV002');

        foreach ([$this->url(), $this->csvUrl()] as $url) {
            $this->actingAs($other)->get($url)->assertForbidden();

            foreach (['admin', 'student', 'guardian'] as $state) {
                $user = User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }

        $this->app['auth']->forgetGuards();
        $this->get($this->url())->assertRedirect(route('login'));
        $this->get($this->csvUrl())->assertRedirect(route('login'));
    }
}
