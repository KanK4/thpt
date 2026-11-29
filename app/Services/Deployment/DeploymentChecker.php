<?php

namespace App\Services\Deployment;

/**
 * Kiểm cấu hình trước khi chạy thật. Lớp thuần: nhận ảnh chụp cấu hình dạng mảng, không đụng CSDL.
 * Thông điệp KHÔNG bao giờ chứa giá trị bí mật (khóa API, APP_KEY).
 */
final class DeploymentChecker
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    /** @param array<string, mixed> $config ảnh chụp cấu hình (xem fromConfig) */
    public function __construct(private readonly array $config) {}

    public static function fromConfig(): self
    {
        $connection = config('database.default');

        return new self([
            'env' => config('app.env'),
            'debug' => config('app.debug'),
            'key' => config('app.key'),
            'url' => config('app.url'),
            'secure_cookie' => config('session.secure'),
            'force_https' => config('app.force_https'),
            'database' => config("database.connections.{$connection}.database"),
            'gemini_key' => config('ai.gemini.api_key'),
        ]);
    }

    /** @return list<array{id: string, status: string, message: string}> */
    public function check(): array
    {
        $c = $this->config;
        $url = is_string($c['url'] ?? null) ? strtolower(trim($c['url'])) : '';
        $database = is_string($c['database'] ?? null) ? trim($c['database']) : '';
        $key = is_string($c['key'] ?? null) ? trim($c['key']) : '';
        $gemini = is_string($c['gemini_key'] ?? null) ? trim($c['gemini_key']) : '';

        return [
            $this->result('app_env', ($c['env'] ?? null) === 'production', 'APP_ENV la production.', 'APP_ENV phai la production.'),
            $this->result('app_debug', ($c['debug'] ?? null) === false, 'APP_DEBUG da tat.', 'APP_DEBUG phai la false (bat se lo thong tin he thong).'),
            $this->result('app_key', $key !== '', 'APP_KEY da co.', 'Thieu APP_KEY (chay php artisan key:generate tren may chu).'),
            $this->result(
                'app_url',
                str_starts_with($url, 'https://') && ! preg_match('#^https://(localhost|127\.0\.0\.1)#', $url),
                'APP_URL dung https.',
                'APP_URL phai la dia chi https that (khong phai http hay localhost).',
            ),
            $this->result('session_secure', ($c['secure_cookie'] ?? null) === true, 'SESSION_SECURE_COOKIE da bat.', 'SESSION_SECURE_COOKIE phai la true.'),
            $this->result('force_https', ($c['force_https'] ?? null) === true, 'APP_FORCE_HTTPS da bat.', 'APP_FORCE_HTTPS phai la true.'),
            $this->result(
                'database',
                $database !== '' && ! str_ends_with($database, '_test'),
                'Ten CSDL khong ket thuc bang _test.',
                'Ten CSDL dang trong hoac ket thuc bang _test (khong dung CSDL test cho chay that).',
            ),
            $gemini !== ''
                ? ['id' => 'gemini', 'status' => self::OK, 'message' => 'Khoa Gemini da cau hinh (khong hien thi gia tri).']
                : ['id' => 'gemini', 'status' => self::WARN, 'message' => 'Chua co GEMINI_API_KEY: Tro ly AI se bao ban khi hoc sinh hoi.'],
        ];
    }

    /** @return array{id: string, status: string, message: string} */
    private function result(string $id, bool $passed, string $ok, string $fail): array
    {
        return ['id' => $id, 'status' => $passed ? self::OK : self::FAIL, 'message' => $passed ? $ok : $fail];
    }
}