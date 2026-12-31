<?php

namespace Tests\Feature\Dashboard;

use App\Enums\ScoreSource;
use App\Enums\SubjectType;
use App\Models\Combination;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
- Trang Tổ hợp xét tuyển của học sinh qua HTTP thật: quyền xem, quyền ghi, chọn, đổi nguồn điểm, bỏ, giới hạn, menu.
 */
class StudentCombinationTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

    private Combination $a00;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();

        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->guardianUser = User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'user_id' => $this->studentUser->id,
            'parent_user_id' => $this->guardianUser->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->a00 = $this->combination('A00');
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function combination(string $code): Combination
    {
        return Combination::create(['code' => $code, 'name' => "To hop {$code}"]);
    }

    private function url(): string
    {
        return route('student.combinations', $this->student);
    }

    private function storeUrl(): string
    {
        return route('student.combinations.store', $this->student);
    }

    private function choice(Student $student, Combination $combination, ScoreSource $source = ScoreSource::Year): StudentCombination
    {
        return StudentCombination::create([
            'student_id' => $student->id,
            'combination_id' => $combination->id,
            'score_source' => $source,
            'academic_year_id' => null,
        ]);
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_merge([
            'combination_id' => $this->a00->id,
            'score_source' => ScoreSource::Semester1->value,
        ], $override);
    }

    // ---------------------------------------------------------------- xem

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
    }

    public function test_hoc_sinh_khac_khong_xem_duoc_trang_to_hop(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $otherUser->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);

        $this->actingAs($otherUser)->get($this->url())->assertForbidden();
    }

    public function test_chua_chon_to_hop_thi_bao_nhe_nhang_va_co_form(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertViewIs('student.combinations')
            ->assertSee('Bạn chưa chọn tổ hợp nào.')
            ->assertSee('name="combination_id"', false)
            ->assertSee('name="score_source"', false);
    }

    public function test_hoc_sinh_thay_to_hop_da_chon_va_chua_du_diem(): void
    {
        $math = Subject::forceCreate([
            'school_id' => $this->school->id,
            'code' => 'TOAN',
            'name' => 'Mon TOAN',
            'type' => SubjectType::Scored,
        ]);
        $this->a00->subjects()->attach($math->id);
        $this->choice($this->student, $this->a00, ScoreSource::Semester1);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('A00')
            ->assertSee('Học kỳ 1')
            ->assertSee('Chưa đủ điểm')
            ->assertSee('Mon TOAN');
    }

    public function test_phu_huynh_xem_duoc_nhung_khong_thay_form_va_nut_bo(): void
    {
        $choice = $this->choice($this->student, $this->a00);

        $this->actingAs($this->guardianUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('A00')
            ->assertDontSee('name="combination_id"', false)
            ->assertDontSee('method="POST" action="'.$this->storeUrl().'"', false)
            ->assertDontSee(route('student.combinations.destroy', [$this->student, $choice]), false);
    }

    public function test_menu_to_hop_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    // ---------------------------------------------------------------- chọn tổ hợp

    public function test_hoc_sinh_chon_to_hop_moi(): void
    {
        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload())
            ->assertRedirect($this->url())
            ->assertSessionHas('status', 'Đã lưu tổ hợp.');

        $choice = StudentCombination::query()->sole();
        $this->assertSame($this->student->id, $choice->student_id);
        $this->assertSame($this->a00->id, $choice->combination_id);
        $this->assertSame(ScoreSource::Semester1, $choice->score_source);
        $this->assertNull($choice->academic_year_id);
    }

    public function test_chon_lai_to_hop_thi_doi_nguon_diem_khong_tao_trung(): void
    {
        $this->actingAs($this->studentUser)->post($this->storeUrl(), $this->payload());
        $this->actingAs($this->studentUser)->post($this->storeUrl(), $this->payload(['score_source' => ScoreSource::Year->value]));

        $this->assertSame(1, StudentCombination::query()->count());
        $this->assertSame(ScoreSource::Year, StudentCombination::query()->sole()->score_source);
    }

    public function test_nguon_diem_sai_hoac_to_hop_khong_ton_tai_thi_bao_loi(): void
    {
        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload(['score_source' => 'abc']))
            ->assertSessionHasErrors('score_source');

        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload(['combination_id' => 999999]))
            ->assertSessionHasErrors('combination_id');

        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), ['combination_id' => '', 'score_source' => ''])
            ->assertSessionHasErrors(['combination_id', 'score_source']);

        $this->assertSame(0, StudentCombination::query()->count());
    }

    public function test_to_hop_thu_tu_vuot_gioi_han_thi_bao_loi_va_van_doi_duoc_to_hop_da_chon(): void
    {
        $others = [$this->combination('A01'), $this->combination('B00'), $this->combination('C00')];

        $this->choice($this->student, $this->a00);
        $this->choice($this->student, $others[0]);
        $this->choice($this->student, $others[1]);

        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload(['combination_id' => $others[2]->id]))
            ->assertSessionHasErrors('combination_id');

        $this->assertSame(3, StudentCombination::query()->count());

        $this->actingAs($this->studentUser)
            ->post($this->storeUrl(), $this->payload(['score_source' => ScoreSource::Semester2->value]))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, StudentCombination::query()->count());
    }

    public function test_phu_huynh_va_admin_khong_chon_duoc_to_hop(): void
    {
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        foreach ([$this->guardianUser, $admin] as $user) {
            $this->actingAs($user)->post($this->storeUrl(), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, StudentCombination::query()->count());
    }

    public function test_hoc_sinh_khac_khong_chon_duoc_to_hop_cho_ban(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        $this->actingAs($otherUser)->post($this->storeUrl(), $this->payload())->assertForbidden();

        $this->assertSame(0, StudentCombination::query()->count());
    }

    // ---------------------------------------------------------------- bỏ tổ hợp

    public function test_hoc_sinh_bo_to_hop_cua_minh(): void
    {
        $choice = $this->choice($this->student, $this->a00);

        $this->actingAs($this->studentUser)
            ->delete(route('student.combinations.destroy', [$this->student, $choice]))
            ->assertRedirect($this->url())
            ->assertSessionHas('status', 'Đã bỏ tổ hợp.');

        $this->assertSame(0, StudentCombination::query()->count());
    }

    public function test_lua_chon_cua_hoc_sinh_khac_thi_bo_tra_404(): void
    {
        $other = Student::create([
            'school_id' => $this->school->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);
        $choice = $this->choice($other, $this->a00);

        $this->actingAs($this->studentUser)
            ->delete(route('student.combinations.destroy', [$this->student, $choice]))
            ->assertNotFound();

        $this->assertSame(1, StudentCombination::query()->count());
    }

    public function test_phu_huynh_khong_bo_duoc_to_hop(): void
    {
        $choice = $this->choice($this->student, $this->a00);

        $this->actingAs($this->guardianUser)
            ->delete(route('student.combinations.destroy', [$this->student, $choice]))
            ->assertForbidden();

        $this->assertSame(1, StudentCombination::query()->count());
    }

    // ---------------------------------------------------------------- giao diện

    public function test_huy_hieu_dem_to_hop_va_the_dung_bo_cuc_moi(): void
    {
        $this->choice($this->student, $this->a00);
        $this->choice($this->student, $this->combination('A01'));

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('Tổ hợp đã chọn (2/3)', $content);
        $this->assertSame(2, preg_match_all('/class="gl-card[ "]/', $content));
        $this->assertStringContainsString('Lưu tổ hợp', $content);
    }

    public function test_chua_chon_to_hop_thi_hien_0_tren_3_va_khung_rong(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('Tổ hợp đã chọn (0/3)', $content);
        $this->assertStringContainsString('class="gl-empty"', $content);
        $this->assertStringNotContainsString('class="gl-card"', $content);
    }
}