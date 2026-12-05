<?php

namespace Tests\Feature\Dashboard;

use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
- Thẻ 11 nhóm 6a: ba layout nạp ui.js ở head và có nút chế độ tối, nút ẩn cho đến khi JavaScript chạy.
 */
class ThemeToggleViewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $student = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $student->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacher->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);

        return [
            'hoc sinh' => $student,
            'giao vien' => $teacher,
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
        ];
    }

    private function page(User $user): string
    {
        return $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();
    }

    public function test_ba_layout_nap_ui_js_o_head_va_co_nut_che_do_toi(): void
    {
        foreach ($this->users() as $who => $user) {
            $content = $this->page($user);

            $script = strpos($content, 'js/ui.js');

            $this->assertNotFalse($script, "{$who} thieu ui.js");
            $this->assertLessThan(strpos($content, '</head>'), $script, "{$who}: ui.js phai nam trong head");
            $this->assertStringContainsString('data-theme-toggle', $content, "{$who} thieu nut che do toi");
            $this->assertStringContainsString('aria-pressed="false"', $content);
            $this->assertStringContainsString('aria-label="Chế độ tối"', $content);
        }
    }

    public function test_nut_bi_an_cho_den_khi_javascript_chay(): void
    {
        foreach ($this->users() as $who => $user) {
            $this->assertMatchesRegularExpression('/data-theme-toggle[^>]*\shidden/', $this->page($user), $who);
        }
    }

    public function test_moi_trang_chi_co_mot_nut(): void
    {
        foreach ($this->users() as $who => $user) {
            $this->assertSame(1, substr_count($this->page($user), 'data-theme-toggle'), $who);
        }
    }

    public function test_trang_dang_nhap_nap_ui_js_o_head_nhung_chua_co_nut(): void
    {
        $content = $this->get(route('login'))->assertOk()->getContent();

        $script = strpos($content, 'js/ui.js');

        $this->assertNotFalse($script);
        $this->assertLessThan(strpos($content, '</head>'), $script);
        $this->assertStringNotContainsString('data-theme-toggle', $content);
    }
}