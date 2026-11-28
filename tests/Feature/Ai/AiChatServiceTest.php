<?php

namespace Tests\Feature\Ai;

use App\Enums\MessageRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\School;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\Ai\AiChatService;
use App\Services\Ai\AiException;
use App\Services\Ai\AiSettings;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\StudentAiContext;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\StudentReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Chat với Trợ lý AI: quyền, công tắc, độ dài, giới hạn ngày, lưu hội thoại, lỗi mô hình. Dùng FakeAiClient, không gọi mạng.
 */
class AiChatServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->student = $this->studentFor($this->studentUser, 'HS001', 'Tran Thi Rieng Tu');

        Setting::create(['school_id' => null, 'setting_key' => config('ai.enabled_key'), 'setting_value' => '1']);
    }

    private function studentFor(User $user, string $code, string $name = 'Hoc sinh'): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_code' => $code,
            'full_name' => $name,
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function service(FakeAiClient $client): AiChatService
    {
        return new AiChatService(
            $client,
            new StudentAiContext(new DashboardService(new StudentReportService())),
            new AiSettings(),
        );
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    public function test_gui_tin_tao_hoi_thoai_va_luu_hai_tin(): void
    {
        $fake = new FakeAiClient('Cau tra loi mau');

        $reply = $this->service($fake)->send($this->studentUser, $this->student, '  Lam sao on Toan?  ');

        $this->assertSame('Cau tra loi mau', $reply->content);
        $this->assertSame(MessageRole::Assistant, $reply->role);
        $this->assertSame(1, AiConversation::query()->count());
        $this->assertSame($this->student->id, AiConversation::query()->sole()->student_id);
        $this->assertSame(['user', 'assistant'], AiMessage::query()->orderBy('id')->pluck('role')->map(fn ($r) => $r->value)->all());
        $this->assertSame('Lam sao on Toan?', AiMessage::query()->orderBy('id')->first()->content);
    }

    public function test_he_thong_co_du_lieu_hoc_tap_va_khong_lo_ho_ten(): void
    {
        $fake = new FakeAiClient();

        $this->service($fake)->send($this->studentUser, $this->student, 'Xin chao');

        $this->assertCount(1, $fake->calls);
        $this->assertStringContainsString('Dữ liệu học tập', $fake->calls[0]['system']);
        $this->assertStringContainsString('Ngày hôm nay', $fake->calls[0]['system']);
        $this->assertStringNotContainsString('Tran Thi Rieng Tu', $fake->calls[0]['system']);
        $this->assertSame('Xin chao', $fake->calls[0]['messages'][0]->content);
    }

    public function test_tiep_tuc_hoi_thoai_gui_kem_lich_su(): void
    {
        $fake = new FakeAiClient('Tra loi');
        $service = $this->service($fake);

        $first = $service->send($this->studentUser, $this->student, 'Cau 1');
        $service->send($this->studentUser, $this->student, 'Cau 2', $first->ai_conversation_id);

        $this->assertSame(1, AiConversation::query()->count());
        $this->assertSame(4, AiMessage::query()->count());
        $this->assertCount(3, $fake->calls[1]['messages']);
        $this->assertSame('Cau 2', $fake->calls[1]['messages'][2]->content);
    }

    public function test_cong_tac_tat_thi_khong_goi_mo_hinh(): void
    {
        Setting::query()->delete();
        $fake = new FakeAiClient();

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service($fake)->send($this->studentUser, $this->student, 'Xin chao'),
            'AI tat phai bao loi',
        );

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, AiMessage::query()->count());
    }

    public function test_chi_chinh_hoc_sinh_moi_duoc_chat(): void
    {
        $fake = new FakeAiClient();
        $others = [
            'phu huynh' => User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            'hoc sinh khac' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service($fake)->send($user, $this->student, 'Xin chao'),
                "{$who} khong duoc chat",
            );
        }

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, AiConversation::query()->count());
    }

    public function test_tin_rong_hoac_qua_dai_bi_tu_choi(): void
    {
        $fake = new FakeAiClient();

        foreach (['', '   ', str_repeat('a', 1001)] as $bad) {
            $this->assertRaises(
                ValidationException::class,
                fn () => $this->service($fake)->send($this->studentUser, $this->student, $bad),
                'Tin sai do dai phai bi tu choi',
            );
        }

        $this->assertSame([], $fake->calls);
    }

    public function test_het_luot_trong_ngay_thi_bi_tu_choi(): void
    {
        config(['ai.limits.daily_messages' => 2]);
        $fake = new FakeAiClient();
        $service = $this->service($fake);

        $service->send($this->studentUser, $this->student, 'Cau 1');
        $service->send($this->studentUser, $this->student, 'Cau 2');

        $this->assertRaises(
            ValidationException::class,
            fn () => $service->send($this->studentUser, $this->student, 'Cau 3'),
            'Qua gioi han ngay phai bi tu choi',
        );

        $this->assertCount(2, $fake->calls);
    }

    public function test_mo_hinh_loi_thi_bao_nhe_nhang_va_khong_luu_gi(): void
    {
        $fake = new FakeAiClient(AiException::http(500));

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service($fake)->send($this->studentUser, $this->student, 'Xin chao'),
            'Mo hinh loi phai thanh ValidationException',
        );

        $this->assertSame(0, AiConversation::query()->count());
        $this->assertSame(0, AiMessage::query()->count());
    }

    public function test_khong_dung_duoc_hoi_thoai_cua_hoc_sinh_khac(): void
    {
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $other = $this->studentFor($otherUser, 'HS002');
        $conversation = AiConversation::create(['school_id' => $this->school->id, 'student_id' => $other->id, 'title' => 'x']);
        $fake = new FakeAiClient();

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service($fake)->send($this->studentUser, $this->student, 'Xin chao', $conversation->id),
            'Hoi thoai cua nguoi khac phai bi tu choi',
        );

        $this->assertSame([], $fake->calls);
        $this->assertSame(0, AiMessage::query()->count());
    }
}