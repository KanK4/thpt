<?php

namespace Tests\Feature\Ai;

use App\Enums\MessageRole;
use App\Services\Ai\AiChatMessage;
use App\Services\Ai\AiException;
use App\Services\Ai\GeminiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;
use Throwable;

/**
- GeminiClient với Http::fake: không bao giờ gọi mạng thật.
 */
class GeminiClientTest extends TestCase
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test:generateContent';

    /** @param array<string, mixed> $override */
    private function client(array $override = []): GeminiClient
    {
        return new GeminiClient(array_replace([
            'api_key' => 'test-key',
            'model' => 'gemini-test',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'timeout' => 20,
            'retry_sleep_ms' => 0,
            'max_output_tokens' => 800,
            'thinking_level' => 'low',
        ], $override));
    }

    /** @return list<AiChatMessage> */
    private function messages(): array
    {
        return [
            new AiChatMessage(MessageRole::User, 'Xin chao'),
            new AiChatMessage(MessageRole::Assistant, 'Chao ban'),
            new AiChatMessage(MessageRole::User, 'Hoi tiep'),
        ];
    }

    /** @return array<string, mixed> */
    private function okBody(string $text = 'Tra loi'): array
    {
        return ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $text]]], 'finishReason' => 'STOP']]];
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): ?Throwable
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return $e;
        }

        $this->fail($message);
    }

    public function test_gui_dung_dia_chi_header_va_than_yeu_cau(): void
    {
        Http::fake([self::URL => Http::response($this->okBody('Xin chao ban'))]);

        $text = $this->client()->generate('SYS', $this->messages());

        $this->assertSame('Xin chao ban', $text);

        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->url() === self::URL
                && $request->method() === 'POST'
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && $data['system_instruction']['parts'][0]['text'] === 'SYS'
                && array_column($data['contents'], 'role') === ['user', 'model', 'user']
                && $data['contents'][2]['parts'][0]['text'] === 'Hoi tiep'
                && $data['generationConfig']['maxOutputTokens'] === 800
                && $data['generationConfig']['thinkingConfig']['thinkingLevel'] === 'low';
        });
    }

    public function test_thinking_level_trong_thi_khong_gui_thinking_config(): void
    {
        Http::fake([self::URL => Http::response($this->okBody())]);

        $this->client(['thinking_level' => ''])->generate('SYS', $this->messages());

        Http::assertSent(fn (Request $request): bool => ! isset($request->data()['generationConfig']['thinkingConfig']));
    }

    public function test_ghep_cac_phan_text_va_bo_phan_thought(): void
    {
        Http::fake([self::URL => Http::response(['candidates' => [['content' => ['parts' => [
            ['text' => 'suy nghi rieng', 'thought' => true],
            ['text' => '  Xin '],
            ['text' => 'chao  '],
        ]]]]])]);

        $this->assertSame('Xin chao', $this->client()->generate('SYS', $this->messages()));
    }

    public function test_thieu_khoa_thi_bao_loi_va_khong_goi_mang(): void
    {
        Http::fake();

        $this->assertRaises(
            AiException::class,
            fn () => $this->client(['api_key' => ''])->generate('SYS', $this->messages()),
            'Thieu khoa API phai bao loi',
        );

        Http::assertNothingSent();
    }

    public function test_khong_co_tin_nhan_nao_thi_bao_loi_tham_so(): void
    {
        Http::fake();

        $this->assertRaises(
            InvalidArgumentException::class,
            fn () => $this->client()->generate('SYS', []),
            'Danh sach tin nhan rong phai bi tu choi',
        );

        Http::assertNothingSent();
    }

    public function test_loi_http_thi_ném_ai_exception_khong_lo_khoa(): void
    {
        $status = 400;

        Http::fake(function () use (&$status) {
            return Http::response(['error' => ['message' => 'chi tiet loi']], $status);
        });

        foreach ([400, 403, 429, 500] as $code) {
            $status = $code;

            $e = $this->assertRaises(
                AiException::class,
                fn () => $this->client()->generate('SYS', $this->messages()),
                "Ma {$code} phai thanh AiException",
            );

            $this->assertSame($code, $e->getCode());
            $this->assertStringNotContainsString('test-key', $e->getMessage());
            $this->assertStringNotContainsString('chi tiet loi', $e->getMessage());
        }
    }

    public function test_loi_ket_noi_hoac_het_thoi_gian_cho_thi_ném_ai_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $e = $this->assertRaises(
            AiException::class,
            fn () => $this->client()->generate('SYS', $this->messages()),
            'Loi ket noi phai thanh AiException',
        );

        $this->assertInstanceOf(ConnectionException::class, $e->getPrevious());
    }

    public function test_bi_chan_hoac_khong_co_noi_dung_thi_ném_ai_exception(): void
    {
        $body = [];

        Http::fake(function () use (&$body) {
            return Http::response($body);
        });

        $bodies = [
            'bi chan' => ['promptFeedback' => ['blockReason' => 'SAFETY']],
            'khong co ung vien' => ['candidates' => []],
            'ung vien khong co phan nao' => ['candidates' => [['finishReason' => 'SAFETY']]],
            'chi toan khoang trang' => $this->okBody("  \n "),
        ];

        foreach ($bodies as $name => $current) {
            $body = $current;

            $this->assertRaises(
                AiException::class,
                fn () => $this->client()->generate('SYS', $this->messages()),
                "Truong hop \"{$name}\" phai bao loi",
            );
        }
    }

    public function test_from_config_doc_cau_hinh_ai_gemini(): void
    {
        config([
            'ai.gemini.api_key' => 'khoa-trong-config',
            'ai.gemini.model' => 'gemini-test',
            'ai.gemini.thinking_level' => 'low',
        ]);
        Http::fake([self::URL => Http::response($this->okBody('OK'))]);

        $this->assertSame('OK', GeminiClient::fromConfig()->generate('SYS', $this->messages()));

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'khoa-trong-config'));
    }

    public function test_loi_503_roi_thanh_cong_thi_thu_lai_va_tra_ve_noi_dung(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
            ->push($this->okBody('Xin chao lai'))]);

        $this->assertSame('Xin chao lai', $this->client()->generate('SYS', $this->messages()));

        Http::assertSentCount(2);
    }

    public function test_503_mai_thi_thu_toi_da_roi_bao_loi(): void
    {
        Http::fake([self::URL => Http::response([], 503)]);

        $e = $this->assertRaises(
            AiException::class,
            fn () => $this->client(['retries' => 2])->generate('SYS', $this->messages()),
            '503 lien tuc phai thanh AiException',
        );

        $this->assertSame(503, $e->getCode());
        Http::assertSentCount(3);
    }

    public function test_loi_400_khong_thu_lai(): void
    {
        Http::fake([self::URL => Http::response([], 400)]);

        $this->assertRaises(
            AiException::class,
            fn () => $this->client()->generate('SYS', $this->messages()),
            '400 phai bao loi ngay',
        );

        Http::assertSentCount(1);
    }
}