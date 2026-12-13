<?php

namespace Tests\Feature\Dashboard;

use App\Enums\MessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\School;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\FakeAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

/**
 * Trang Trợ lý AI qua HTTP thật: quyền, công tắc, gửi tin, lịch sử, lỗi, menu. Dùng FakeAiClient, không gọi mạng.
 */
class StudentAiTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private User $guardianUser;

    private Student $student;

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
    }

    // ---------------------------------------------------------------- dựng dữ liệu

    private function enableAi(): void
    {
        Setting::create(['school_id' => null, 'setting_key' => config('ai.enabled_key'), 'setting_value' => '1']);
    }

    private function fake(string|Throwable $reply = 'Tra loi mau'): FakeAiClient
    {
        $fake = new FakeAiClient($reply);
        $this->app->instance(AiClient::class, $fake);

        return $fake;
    }

    private function url(array $query = []): string
    {
        return route('student.ai', ['student' => $this->student] + $query);
    }

    private function sendUrl(): string
    {
        return route('student.ai.send', $this->student);
    }

    private function otherStudent(): Student
    {
        $user = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);

        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_code' => 'HS002',
            'full_name' => 'Hoc sinh HS002',
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function conversationOf(Student $student, string $title = 'Cau hoi cu'): AiConversation
    {
        $conversation = AiConversation::create(['school_id' => $this->school->id, 'student_id' => $student->id, 'title' => $title]);
        $conversation->messages()->create(['role' => MessageRole::User, 'content' => 'Noi dung hoi '.$title]);
        $conversation->messages()->create(['role' => MessageRole::Assistant, 'content' => 'Noi dung tra loi '.$title]);

        return $conversation;
    }

    // ---------------------------------------------------------------- quyền

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_trang_dang_nhap(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
        $this->post($this->sendUrl(), ['message' => 'Xin chao'])->assertRedirect(route('login'));
    }

    public function test_phu_huynh_admin_giao_vien_va_hoc_sinh_khac_bi_403(): void
    {
        $this->enableAi();
        $this->fake();

        $others = [
            'phu huynh' => $this->guardianUser,
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            'giao vien' => User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            'hoc sinh khac' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $user) {
            $this->actingAs($user)->get($this->url())->assertForbidden();
            $this->actingAs($user)->post($this->sendUrl(), ['message' => 'Xin chao'])->assertForbidden();
        }

        $this->assertSame(0, AiMessage::query()->count());
    }

    // ---------------------------------------------------------------- xem trang

    public function test_ai_tat_thi_bao_dang_tat_va_khong_co_form(): void
    {
        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertViewIs('student.ai')
            ->assertSee('Trợ lý AI đang tắt.')
            ->assertDontSee('name="message"', false);
    }

    public function test_ai_bat_thi_hien_form_va_cuoc_tro_chuyen_moi(): void
    {
        $this->enableAi();

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('name="message"', false)
            ->assertSee('Cuộc trò chuyện mới')
            ->assertSee('Bạn chưa có cuộc trò chuyện nào.')
            ->assertDontSee('Trợ lý AI đang tắt.');
    }

    public function test_hoc_sinh_mo_lai_cuoc_tro_chuyen_cua_minh(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->student);

        $this->actingAs($this->studentUser)
            ->get($this->url(['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('Noi dung hoi Cau hoi cu')
            ->assertSee('Noi dung tra loi Cau hoi cu')
            ->assertSee('name="conversation_id"', false);
    }

    public function test_cuoc_tro_chuyen_cua_hoc_sinh_khac_thi_404(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->otherStudent(), 'Rieng tu');

        $this->actingAs($this->studentUser)
            ->get($this->url(['conversation' => $conversation->id]))
            ->assertNotFound();
    }

    public function test_menu_tro_ly_ai_tro_toi_route_that_va_duoc_danh_dau_dang_xem(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($this->url(), '/').'"\s+aria-current="page"/',
            $content,
        );
    }

    // ---------------------------------------------------------------- gửi tin

    public function test_gui_tin_tao_cuoc_tro_chuyen_va_chuyen_ve_trang_do(): void
    {
        $this->enableAi();
        $this->fake('Cau tra loi tu AI');

        $this->actingAs($this->studentUser)->post($this->sendUrl(), ['message' => 'Lam sao on Toan?']);

        $conversation = AiConversation::query()->sole();

        $this->actingAs($this->studentUser)
            ->get($this->url(['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('Lam sao on Toan?')
            ->assertSee('Cau tra loi tu AI');

        $this->assertSame($this->student->id, $conversation->student_id);
        $this->assertSame(2, AiMessage::query()->count());
    }

    public function test_gui_tin_xong_chuyen_ve_trang_voi_tham_so_conversation(): void
    {
        $this->enableAi();
        $this->fake();

        $response = $this->actingAs($this->studentUser)->post($this->sendUrl(), ['message' => 'Xin chao']);

        $response->assertRedirect($this->url(['conversation' => AiConversation::query()->sole()->id]));
    }

    public function test_tiep_tuc_cuoc_tro_chuyen_khong_tao_cuoc_moi(): void
    {
        $this->enableAi();
        $this->fake();
        $conversation = $this->conversationOf($this->student);

        $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Cau tiep theo', 'conversation_id' => $conversation->id])
            ->assertRedirect($this->url(['conversation' => $conversation->id]));

        $this->assertSame(1, AiConversation::query()->count());
        $this->assertSame(4, AiMessage::query()->count());
    }

    public function test_khong_gui_tin_vao_cuoc_tro_chuyen_cua_hoc_sinh_khac(): void
    {
        $this->enableAi();
        $fake = $this->fake();
        $conversation = $this->conversationOf($this->otherStudent(), 'Rieng tu');

        $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Xin chao', 'conversation_id' => $conversation->id])
            ->assertForbidden();

        $this->assertSame([], $fake->calls);
        $this->assertSame(2, AiMessage::query()->count());
    }

    public function test_ai_tat_thi_gui_tin_bao_loi_va_khong_goi_mo_hinh(): void
    {
        $fake = $this->fake();

        $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Xin chao'])
            ->assertSessionHasErrors('message');

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, AiMessage::query()->count());
    }

    public function test_tin_rong_hoac_qua_dai_thi_bao_loi(): void
    {
        $this->enableAi();
        $fake = $this->fake();

        foreach (['', '   ', str_repeat('a', 1001)] as $bad) {
            $this->actingAs($this->studentUser)
                ->post($this->sendUrl(), ['message' => $bad])
                ->assertSessionHasErrors('message');
        }

        $this->assertSame([], $fake->calls);
    }

    public function test_mo_hinh_loi_thi_bao_nhe_nhang_va_khong_luu_gi(): void
    {
        $this->enableAi();
        $this->fake(AiException::http(500));

        $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Xin chao'])
            ->assertSessionHasErrors('message');

        $this->assertSame(0, AiConversation::query()->count());
        $this->assertSame(0, AiMessage::query()->count());
    }

    public function test_loi_hien_o_dau_trang_sau_khi_gui_that_bai(): void
    {
        $this->enableAi();
        $this->fake(AiException::http(500));

        $this->actingAs($this->studentUser)->from($this->url())->post($this->sendUrl(), ['message' => 'Xin chao']);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('Trợ lý AI đang bận, bạn thử lại sau ít phút nhé.');
    }
        // ---------------------------------------------------------------- giao diện

    public function test_chua_co_tin_nhan_thi_hien_goi_y_va_nap_student_ai_js(): void
    {
        $this->enableAi();

        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('class="ds-card ai-chat"', $content);
        $this->assertSame(4, substr_count($content, 'data-ai-fill="'));
        $this->assertStringNotContainsString('class="ai-log"', $content);
        $this->assertStringContainsString('js/student-ai.js', $content);
    }

    public function test_cuoc_tro_chuyen_dang_xem_co_chu_dang_xem_va_khung_tin_nhan(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->student);
        $this->conversationOf($this->student, 'Cau hoi khac');

        $content = $this->actingAs($this->studentUser)
            ->get($this->url(['conversation' => $conversation->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($content, 'ai-conv is-active'));
        $this->assertStringContainsString('Đang xem', $content);
        $this->assertStringContainsString('class="ai-log"', $content);
        $this->assertSame(1, substr_count($content, 'ai-msg ai-msg--me'));
        $this->assertSame(1, substr_count($content, 'ai-msg ai-msg--ai'));
        $this->assertStringNotContainsString('data-ai-fill="', $content);
    }

    public function test_ai_tat_thi_khong_nap_student_ai_js(): void
    {
        $content = $this->actingAs($this->studentUser)->get($this->url())->assertOk()->getContent();

        $this->assertStringContainsString('Trợ lý AI đang tắt.', $content);
        $this->assertStringNotContainsString('js/student-ai.js', $content);
    }

    
    // ---------------------------------------------------------------- xóa cuộc trò chuyện

    private function destroyUrl(AiConversation $conversation): string
    {
        return route('student.ai.destroy', ['student' => $this->student, 'conversation' => $conversation->id]);
    }

    private function destroyAllUrl(): string
    {
        return route('student.ai.destroy-all', $this->student);
    }

    public function test_trang_co_nut_xoa_tung_cuoc_va_xoa_tat_ca(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->student);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertSee('action="'.$this->destroyUrl($conversation).'"', false)
            ->assertSee('action="'.$this->destroyAllUrl().'"', false)
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_khach_khong_xoa_duoc(): void
    {
        $conversation = $this->conversationOf($this->student);

        $this->delete($this->destroyUrl($conversation))->assertRedirect(route('login'));
        $this->delete($this->destroyAllUrl())->assertRedirect(route('login'));

        $this->assertSame(1, AiConversation::query()->count());
    }

    public function test_phu_huynh_admin_giao_vien_va_hoc_sinh_khac_khong_xoa_duoc(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->student);

        $others = [
            $this->guardianUser,
            User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]),
            User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $user) {
            $this->actingAs($user)->delete($this->destroyUrl($conversation))->assertForbidden();
            $this->actingAs($user)->delete($this->destroyAllUrl())->assertForbidden();
        }

        $this->assertSame(1, AiConversation::query()->count());
    }

    public function test_xoa_dung_mot_cuoc_va_giu_cac_cuoc_khac(): void
    {
        $this->enableAi();
        $first = $this->conversationOf($this->student, 'Cuoc A');
        $second = $this->conversationOf($this->student, 'Cuoc B');

        $this->actingAs($this->studentUser)
            ->delete($this->destroyUrl($first))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($first);
        $this->assertNotSoftDeleted($second);

        $this->actingAs($this->studentUser)
            ->get($this->url())
            ->assertOk()
            ->assertDontSee('Cuoc A')
            ->assertSee('Cuoc B');
    }

    public function test_xoa_cuoc_dang_xem_thi_ve_trang_cuoc_tro_chuyen_moi(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->student);

        $this->actingAs($this->studentUser)
            ->delete($this->destroyUrl($conversation), ['current' => $conversation->id])
            ->assertRedirect($this->url());
    }

    public function test_xoa_cuoc_khac_thi_o_lai_cuoc_dang_xem(): void
    {
        $this->enableAi();
        $viewing = $this->conversationOf($this->student, 'Dang xem');
        $other = $this->conversationOf($this->student, 'Cuoc khac');

        $this->actingAs($this->studentUser)
            ->delete($this->destroyUrl($other), ['current' => $viewing->id])
            ->assertRedirect($this->url(['conversation' => $viewing->id]));
    }

    public function test_xoa_cuoc_cua_hoc_sinh_khac_thi_404(): void
    {
        $this->enableAi();
        $conversation = $this->conversationOf($this->otherStudent(), 'Rieng tu');

        $this->actingAs($this->studentUser)
            ->delete($this->destroyUrl($conversation))
            ->assertNotFound();

        $this->assertNotSoftDeleted($conversation);
    }

    public function test_cuoc_da_xoa_khong_mo_lai_va_khong_gui_tiep_duoc(): void
    {
        $this->enableAi();
        $fake = $this->fake();
        $conversation = $this->conversationOf($this->student);

        $this->actingAs($this->studentUser)->delete($this->destroyUrl($conversation));

        $this->actingAs($this->studentUser)
            ->get($this->url(['conversation' => $conversation->id]))
            ->assertNotFound();

        $response = $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Xin chao', 'conversation_id' => $conversation->id]);

        $this->assertContains($response->status(), [403, 404]);
        $this->assertSame([], $fake->calls);
    }

    public function test_xoa_tat_ca_chi_xoa_cuoc_cua_minh(): void
    {
        $this->enableAi();
        $first = $this->conversationOf($this->student, 'Cuoc A');
        $second = $this->conversationOf($this->student, 'Cuoc B');
        $others = $this->conversationOf($this->otherStudent(), 'Rieng tu');

        $this->actingAs($this->studentUser)
            ->delete($this->destroyAllUrl())
            ->assertRedirect($this->url());

        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertNotSoftDeleted($others);
    }

    public function test_xoa_cuoc_tro_chuyen_van_tinh_vao_gioi_han_ngay(): void
    {
        config(['ai.limits.daily_messages' => 2]);
        $this->enableAi();
        $fake = $this->fake();

        foreach (['Cau 1', 'Cau 2'] as $message) {
            $this->actingAs($this->studentUser)
                ->post($this->sendUrl(), ['message' => $message])
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($this->studentUser)->delete($this->destroyAllUrl());

        $this->actingAs($this->studentUser)
            ->post($this->sendUrl(), ['message' => 'Cau 3'])
            ->assertSessionHasErrors('message');

        $this->assertCount(2, $fake->calls);
    }
}