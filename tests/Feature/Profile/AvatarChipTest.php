<?php

namespace Tests\Feature\Profile;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Ảnh đại diện ở ô tên góc phải của giáo viên và admin (nhóm 3b), và hàm User::initials().
 */
class AvatarChipTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->school = School::factory()->create();
    }

    private function staff(string $state): User
    {
        return User::factory()->passwordChanged()->{$state}()->create([
            'school_id' => $this->school->id,
            'full_name' => 'Le Van Binh',
        ]);
    }

    public function test_chua_co_anh_thi_o_ten_hien_chu_cai_dau(): void
    {
        foreach (['teacher', 'admin'] as $role) {
            $content = $this->actingAs($this->staff($role))->get(route('profile.show'))->assertOk()->getContent();

            $this->assertStringContainsString('class="tch-user-avatar" aria-hidden="true">LB</span>', $content, $role);
            $this->assertStringNotContainsString('class="tch-user-avatar has-img"', $content, $role);
        }
    }

    public function test_co_anh_thi_o_ten_hien_anh(): void
    {
        foreach (['teacher', 'admin'] as $role) {
            $user = $this->staff($role);
            $this->actingAs($user)->post(route('profile.avatar.store'), [
                'avatar' => UploadedFile::fake()->image('anh.jpg', 500, 500),
            ]);

            $content = $this->get(route('notifications.index'))->assertOk()->getContent();

            $this->assertSame(1, substr_count($content, 'class="tch-user-avatar has-img"'), $role);
            $this->assertStringContainsString('src="'.$user->fresh()->avatarUrl().'"', $content, $role);
            $this->assertStringNotContainsString('>LB</span>', $content, $role);
        }
    }

    public function test_chu_cai_dau_cua_ho_va_ten(): void
    {
        $this->assertSame('NA', User::factory()->make(['full_name' => 'Nguyen Van An'])->initials());
        $this->assertSame('NA', User::factory()->make(['full_name' => '  Nguyen   An  '])->initials());
        $this->assertSame('B', User::factory()->make(['full_name' => 'Binh'])->initials());
        $this->assertSame('ĐB', User::factory()->make(['full_name' => 'đới Sơn Bình'])->initials());
        $this->assertSame('', User::factory()->make(['full_name' => '   '])->initials());
    }
}