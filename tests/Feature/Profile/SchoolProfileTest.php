<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_doi_ten_va_anh_truong(): void
    {
        Storage::fake('local');
        $school = School::factory()->create();
        $admin = User::factory()->admin()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->put('/truong', ['school_name' => 'THPT Việt Trì'])->assertRedirect('/truong');
        $this->actingAs($admin)->post('/truong/anh', ['school_logo' => UploadedFile::fake()->image('logo.png', 600, 300)])
            ->assertRedirect('/truong');

        $this->assertSame('THPT Việt Trì', $school->fresh()->name);
        Storage::disk('local')->assertExists($school->fresh()->logo_path);
        $this->actingAs($admin->fresh())->get('/truong')->assertOk()->assertSee('THPT Việt Trì')->assertSee('Chọn ảnh trường');
        $this->actingAs($admin->fresh())->get('/ca-nhan')->assertOk()->assertDontSee('Chọn ảnh trường');
    }

    public function test_admin_doi_ma_truong_va_thay_o_trang_ca_nhan(): void
    {
        $school = School::factory()->create();
        School::factory()->create(['code' => 'DATRUNG']);
        $admin = User::factory()->admin()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->put('/truong', ['school_name' => 'THPT A', 'school_code' => 'DATRUNG'])
            ->assertSessionHasErrorsIn('school', 'school_code');
        $this->actingAs($admin)->put('/truong', ['school_name' => 'THPT A', 'school_code' => 'THPT-A'])->assertRedirect('/truong');
        $this->actingAs($admin->fresh())->get('/ca-nhan')->assertSee('THPT-A');
    }

    public function test_admin_doi_ten_dang_nhap(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->admin()->create(['school_id' => $school->id, 'password' => 'Matkhau@123']);

        $this->actingAs($admin)->put('/ca-nhan/ten-dang-nhap', ['username' => 'quanly.moi', 'confirm_password' => 'sai'])
            ->assertSessionHasErrorsIn('username', 'confirm_password');
        $this->actingAs($admin)->put('/ca-nhan/ten-dang-nhap', ['full_name' => 'Nguyễn Văn Quản', 'username' => 'quanly.moi', 'confirm_password' => 'Matkhau@123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('quanly.moi', $admin->fresh()->username);
        $this->assertSame('Nguyễn Văn Quản', $admin->fresh()->full_name);

        $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
        $this->actingAs($teacher)->put('/ca-nhan/ten-dang-nhap', ['username' => 'tenkhac1'])->assertForbidden();
    }

    public function test_admin_xoa_anh_truong(): void
    {
        Storage::fake('local');
        $school = School::factory()->create();
        $admin = User::factory()->admin()->create(['school_id' => $school->id]);
        $this->actingAs($admin)->post('/truong/anh', ['school_logo' => UploadedFile::fake()->image('logo.png')]);
        $path = $school->fresh()->logo_path;

        $this->actingAs($admin->fresh())->delete('/truong/anh')->assertRedirect('/truong');

        $this->assertNull($school->fresh()->logo_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_giao_vien_khong_doi_duoc(): void
    {
        $teacher = User::factory()->teacher()->create(['school_id' => School::factory()->create()->id]);

        $this->actingAs($teacher)->put('/truong', ['school_name' => 'X'])->assertForbidden();
    }

    public function test_ten_va_anh_truong_hien_o_trang_dang_nhap(): void
    {
        Storage::fake('local');
        $school = School::factory()->create(['name' => 'Trường THPT Việt Trì']);
        Storage::disk('local')->put('school-logos/logo.png', 'png');
        $school->forceFill(['logo_path' => 'school-logos/logo.png'])->save();

        $this->get('/login')->assertOk()->assertSee('THPT Việt Trì')->assertSee('class="school-logo"', false);
        $this->get('/truong/anh')->assertOk();
    }
}
