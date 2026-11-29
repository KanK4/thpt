<?php

namespace App\Services\Ai;

use App\Enums\MessageRole;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
- Gọi Google Gemini qua REST (generateContent). Khóa API chỉ đi trong header, đọc từ config('ai.gemini').
- Bỏ các phần "thought" (nếu mô hình trả kèm) và chỉ ghép phần text của ứng viên đầu tiên.
 */
final class GeminiClient implements AiClient
{
    /** @param array<string, mixed> $config nội dung config('ai.gemini') */
    public function __construct(private readonly array $config) {}

    public static function fromConfig(): self
    {
        return new self(config('ai.gemini'));
    }

    public function generate(string $systemPrompt, array $messages): string
    {
        $apiKey = (string) ($this->config['api_key'] ?? '');

        if ($apiKey === '') {
            throw AiException::notConfigured();
        }

        if ($messages === []) {
            throw new InvalidArgumentException('Cần ít nhất một tin nhắn để gửi cho mô hình AI.');
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->asJson()
                ->timeout((int) $this->config['timeout'])
                ->retry(
                    ((int) ($this->config['retries'] ?? 2)) + 1,
                    (int) ($this->config['retry_sleep_ms'] ?? 1500),
                    fn ($exception): bool => $exception instanceof RequestException
                        && in_array($exception->response->status(), [429, 500, 502, 503, 504], true),
                    throw: false,
                )
                ->post($this->url(), $this->body($systemPrompt, $messages));
        } catch (ConnectionException $e) {
            throw AiException::connection($e);
        }

        if ($response->failed()) {
            throw AiException::http($response->status());
        }

        return $this->extractText($response->json() ?? []);
    }

    private function url(): string
    {
        return rtrim((string) $this->config['base_url'], '/').'/models/'.rawurlencode((string) $this->config['model']).':generateContent';
    }

    /**
- @param list<AiChatMessage> $messages
- @return array<string, mixed>
     */
    private function body(string $systemPrompt, array $messages): array
    {
        $generation = ['maxOutputTokens' => (int) $this->config['max_output_tokens']];
        $level = $this->config['thinking_level'] ?? null;

        if (is_string($level) && $level !== '') {
            $generation['thinkingConfig'] = ['thinkingLevel' => $level];
        }

        return [
            'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => array_map(
                fn (AiChatMessage $message): array => [
                    'role' => $message->role === MessageRole::Assistant ? 'model' : 'user',
                    'parts' => [['text' => $message->content]],
                ],
                $messages,
            ),
            'generationConfig' => $generation,
        ];
    }

    /** @param array<string, mixed> $data */
    private function extractText(array $data): string
    {
        $blocked = data_get($data, 'promptFeedback.blockReason');

        if (is_string($blocked) && $blocked !== '') {
            throw AiException::blocked($blocked);
        }

        $parts = data_get($data, 'candidates.0.content.parts', []);
        $text = '';

        foreach (is_array($parts) ? $parts : [] as $part) {
            if (! is_array($part) || ($part['thought'] ?? false) === true) {
                continue;
            }

            $text .= is_string($part['text'] ?? null) ? $part['text'] : '';
        }

        $text = trim($text);

        if ($text === '') {
            throw AiException::emptyResponse((string) data_get($data, 'candidates.0.finishReason', 'unknown'));
        }

        return $text;
    }
}