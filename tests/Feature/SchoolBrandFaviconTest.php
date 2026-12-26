<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolBrandFaviconTest extends TestCase
{
    use RefreshDatabase;

    public function test_doi_ten_va_xoa_anh_truong_thi_trang_doi_theo(): void
    {
        $school = School::create(['name' => 'Trường THPT Cũ', 'code' => 'CU']);
        $school->forceFill(['logo_path' => 'school-logos/abcdefgh.png'])->save();
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->get(route('admin.school.edit'))->assertSee(route('school.logo', ['v' => 'abcdefgh']), false);

        $this->actingAs($admin)->delete(route('school.logo.destroy'));
        $school->update(['name' => 'Trường THPT Mới']);

        $this->actingAs($admin->fresh())->get(route('admin.school.edit'))
            ->assertSee('THPT Mới')->assertDontSee('THPT Cũ')
            ->assertSee('img/favicon.svg', false)->assertDontSee('?v=abcdefgh', false);
    }
}
