<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
- Giao diện ảnh đại diện (nhóm 3a): form ở trang Cá nhân của bốn vai trò, ảnh ở trang Cá nhân
- và khối người dùng góc phải của học sinh, khung lỗi ảnh tách khỏi lỗi mật khẩu.
 */
class AvatarViewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->school = School::factory()->create();
    }

    private function studentUser(): User
    {
        $user = User::factory()->passwordChanged()->student()->create([
            'school_id' => $this->school->id,
            'full_name' => 'Nguyen Van An',
        ]);

        Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_code' => 'HS001',
            'full_name' => 'Nguyen Van An',
            'date_of_birth' => '2009-01-01',
        ]);

        return $user;
    }

    private function upload(User $user): void
    {
        $this->actingAs($user)->post(route('profile.avatar.store'), [
            'avatar' => UploadedFile::fake()->image('anh.jpg', 600, 400),
        ]);
    }

    private function page(User $user): string
    {
        return $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();
    }

    public function test_chua_co_anh_thi_hien_form_chu_cai_va_khong_co_nut_xoa(): void
    {
        $content = $this->page($this->studentUser());

        $this->assertStringContainsString('action="'.route('profile.avatar.store').'"', $content);
        $this->assertStringContainsString('enctype="multipart/form-data"', $content);
        $this->assertStringContainsString('name="avatar"', $content);
                $this->assertStringContainsString('>Chọn ảnh</label>', $content);
        $this->assertStringContainsString('Chưa chọn ảnh', $content);
        $this->assertStringContainsString('aria-hidden="true">NA</span>', $content);
        $this->assertStringNotContainsString('class="av has-img"', $content);
        $this->assertStringNotContainsString('Xóa ảnh', $content);
    }

    public function test_co_anh_thi_hien_anh_o_the_va_goc_phai_va_co_nut_xoa(): void
    {
        $user = $this->studentUser();
        $this->upload($user);

        $content = $this->page($user);

        $this->assertStringContainsString('class="av av--lg has-img"', $content);
        $this->assertStringContainsString('class="av has-img"', $content);
        $this->assertSame(2, substr_count($content, 'src="'.$user->fresh()->avatarUrl().'"'));
        $this->assertStringContainsString('/ca-nhan/anh-dai-dien?v=', $content);
        $this->assertStringContainsString('Xóa ảnh', $content);
        $this->assertStringNotContainsString('aria-hidden="true">NA</span>', $content);
    }

    public function test_duong_dan_anh_doi_khi_thay_anh(): void
    {
        $user = $this->studentUser();

        $this->upload($user);
        $first = $user->fresh()->avatarUrl();
        $this->upload($user);

        $this->assertNotSame($first, $user->fresh()->avatarUrl());
    }

    public function test_giao_vien_va_admin_cung_co_form_va_nut_xoa_sau_khi_co_anh(): void
    {
        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        Teacher::create([
            'school_id' => $this->school->id,
            'user_id' => $teacher->id,
            'teacher_code' => 'GV001',
            'full_name' => 'Giao vien GV001',
        ]);
        $admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);

        foreach ([$teacher, $admin] as $user) {
            $before = $this->page($user);
            $this->assertStringContainsString('action="'.route('profile.avatar.store').'"', $before);
            $this->assertStringNotContainsString('Xóa ảnh', $before);

            $this->upload($user);

            $after = $this->page($user);
            $this->assertStringContainsString('src="'.$user->fresh()->avatarUrl().'"', $after);
            $this->assertStringContainsString('Xóa ảnh', $after);
        }
    }

    public function test_loi_anh_hien_khung_rieng_khong_lan_voi_loi_mat_khau(): void
    {
        $user = $this->studentUser();

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->post(route('profile.avatar.store'), ['avatar' => UploadedFile::fake()->createWithContent('a.jpg', 'khong phai anh')])
            ->assertRedirect(route('profile.show'));

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Chưa đổi được ảnh đại diện')
            ->assertSee('Tệp không phải là ảnh hợp lệ.')
            ->assertDontSee('Chưa đổi được mật khẩu');
    }

    public function test_loi_mat_khau_khong_hien_khung_loi_anh(): void
    {
        $user = $this->studentUser();

        $this->actingAs($user)
            ->from(route('profile.show'))
            ->put(route('password.update'), ['current_password' => 'sai', 'password' => 'mat-khau-moi-123', 'password_confirmation' => 'mat-khau-moi-123']);

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Chưa đổi được mật khẩu')
            ->assertDontSee('Chưa đổi được ảnh đại diện');
    }
}