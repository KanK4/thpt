<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
- Ảnh đại diện qua HTTP thật: quyền, tải lên, kiểm tra tệp, xử lý lại ảnh, thay, xóa, chỉ chính chủ xem.
 */
class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->school = School::factory()->create();
    }

    private function user(string $state = 'student'): User
    {
        return User::factory()->passwordChanged()->{$state}()->create(['school_id' => $this->school->id]);
    }

    private function image(string $ext = 'jpg', int $width = 600, int $height = 400): UploadedFile
    {
        return UploadedFile::fake()->image('anh.'.$ext, $width, $height);
    }

    private function upload(User $user, ?UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('profile.avatar.store'), $file === null ? [] : ['avatar' => $file]);
    }

    private function storedFiles(): int
    {
        return count(Storage::disk('local')->allFiles('avatars'));
    }

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get(route('profile.avatar.show'))->assertRedirect(route('login'));
        $this->post(route('profile.avatar.store'), [])->assertRedirect(route('login'));
        $this->delete(route('profile.avatar.destroy'))->assertRedirect(route('login'));
    }

    public function test_ca_bon_vai_tro_tai_anh_len_duoc(): void
    {
        foreach (['student', 'guardian', 'teacher', 'admin'] as $role) {
            $user = $this->user($role);

            $this->upload($user, $this->image())
                ->assertRedirect(route('profile.show'))
                ->assertSessionHas('status', 'Đã cập nhật ảnh đại diện.');

            $this->assertNotNull($user->fresh()->avatar_path, $role);
        }

        $this->assertSame(4, $this->storedFiles());
    }

    public function test_anh_duoc_cat_vuong_256px_va_luu_jpeg_ten_ngau_nhien(): void
    {
        $user = $this->user();

        $this->upload($user, $this->image('png', 800, 300));

        $path = $user->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.jpg$#', $path);

        $info = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame(256, $info[0]);
        $this->assertSame(256, $info[1]);
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
    }

    public function test_nhan_anh_webp(): void
    {
        if (! function_exists('imagecreatefromwebp') || ! function_exists('imagewebp')) {
            $this->markTestSkipped('GD khong ho tro WebP.');
        }

        $user = $this->user();

        $this->upload($user, $this->image('webp'))->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->avatar_path);
    }

    public function test_tai_anh_moi_thi_xoa_anh_cu(): void
    {
        $user = $this->user();

        $this->upload($user, $this->image());
        $first = $user->fresh()->avatar_path;
        $this->upload($user, $this->image());
        $second = $user->fresh()->avatar_path;

        $this->assertNotSame($first, $second);
        $this->disk()->assertMissing($first);
        $this->disk()->assertExists($second);
        $this->assertSame(1, $this->storedFiles());
    }

    public function test_tep_sai_thi_bi_tu_choi_va_khong_luu(): void
    {
        $user = $this->user();

        $cases = [
            'thieu tep' => null,
            'pdf' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'qua 2 MB' => UploadedFile::fake()->create('a.jpg', 3000, 'image/jpeg'),
            'dat ten .jpg nhung noi dung la chu' => UploadedFile::fake()->createWithContent('a.jpg', 'day khong phai anh'),
        ];

        foreach ($cases as $name => $file) {
            $this->upload($user, $file)->assertSessionHasErrors('avatar');
        }

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame(0, $this->storedFiles());
    }

    public function test_chu_tai_khoan_xem_duoc_anh_cua_minh(): void
    {
        $user = $this->user();
        $this->upload($user, $this->image());

        $response = $this->actingAs($user)->get(route('profile.avatar.show'));

        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_chua_co_anh_thi_404_va_khong_xem_duoc_anh_cua_nguoi_khac(): void
    {
        $owner = $this->user();
        $other = $this->user('teacher');
        $this->upload($owner, $this->image());

        $this->actingAs($other)->get(route('profile.avatar.show'))->assertNotFound();
    }

    public function test_xoa_anh_xoa_tep_va_quay_ve_chu_cai(): void
    {
        $user = $this->user();
        $this->upload($user, $this->image());
        $path = $user->fresh()->avatar_path;

        $this->actingAs($user)
            ->delete(route('profile.avatar.destroy'))
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('status', 'Đã xóa ảnh đại diện.');

        $this->assertNull($user->fresh()->avatar_path);
        $this->disk()->assertMissing($path);
    }

    public function test_xoa_khi_chua_co_anh_van_khong_loi(): void
    {
        $this->actingAs($this->user())
            ->delete(route('profile.avatar.destroy'))
            ->assertRedirect(route('profile.show'));
    }

    public function test_xoa_anh_cua_minh_khong_dung_den_anh_nguoi_khac(): void
    {
        $a = $this->user();
        $b = $this->user('teacher');
        $this->upload($a, $this->image());
        $this->upload($b, $this->image());

        $this->actingAs($a)->delete(route('profile.avatar.destroy'));

        $this->assertNull($a->fresh()->avatar_path);
        $this->disk()->assertExists($b->fresh()->avatar_path);
    }
}