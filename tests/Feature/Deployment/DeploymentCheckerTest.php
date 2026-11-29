<?php

namespace Tests\Feature\Deployment;

use App\Services\Deployment\DeploymentChecker;
use Tests\TestCase;

/**
 * Kiểm cấu hình chạy thật: từng điều kiện đạt và không đạt, khóa Gemini chỉ là cảnh báo. Không cần CSDL.
 */
class DeploymentCheckerTest extends TestCase
{
    /** @param array<string, mixed> $override */
    private function config(array $override = []): array
    {
        return array_replace([
            'env' => 'production',
            'debug' => false,
            'key' => 'base64:abcdefghijklmnopqrstuvwxyz',
            'url' => 'https://truong.example.vn',
            'secure_cookie' => true,
            'force_https' => true,
            'database' => 'hoc_tap_thpt_that',
            'gemini_key' => 'khoa-bi-mat-123',
        ], $override);
    }

    private function statusOf(array $config, string $id): string
    {
        foreach ((new DeploymentChecker($config))->check() as $result) {
            if ($result['id'] === $id) {
                return $result['status'];
            }
        }

        $this->fail("Khong co muc kiem tra {$id}");
    }

    public function test_cau_hinh_chay_that_day_du_thi_tat_ca_dat(): void
    {
        foreach ((new DeploymentChecker($this->config()))->check() as $result) {
            $this->assertSame(DeploymentChecker::OK, $result['status'], $result['id']);
        }
    }

    public function test_tung_dieu_kien_sai_thi_bao_loi(): void
    {
        $cases = [
            'app_env' => ['env' => 'local'],
            'app_debug' => ['debug' => true],
            'app_key' => ['key' => ''],
            'app_url' => ['url' => 'http://truong.example.vn'],
            'session_secure' => ['secure_cookie' => null],
            'force_https' => ['force_https' => false],
            'database' => ['database' => 'hoc_tap_thpt_test'],
        ];

        foreach ($cases as $id => $override) {
            $this->assertSame(DeploymentChecker::FAIL, $this->statusOf($this->config($override), $id), $id);
        }
    }

    public function test_url_localhost_hoac_trong_thi_bao_loi(): void
    {
        foreach (['https://localhost', 'https://127.0.0.1:8000', '', null] as $url) {
            $this->assertSame(DeploymentChecker::FAIL, $this->statusOf($this->config(['url' => $url]), 'app_url'));
        }
    }

    public function test_ten_csdl_trong_thi_bao_loi(): void
    {
        $this->assertSame(DeploymentChecker::FAIL, $this->statusOf($this->config(['database' => '']), 'database'));
    }

    public function test_thieu_khoa_gemini_chi_la_canh_bao(): void
    {
        foreach (['', null] as $key) {
            $this->assertSame(DeploymentChecker::WARN, $this->statusOf($this->config(['gemini_key' => $key]), 'gemini'));
        }
    }

    public function test_thong_diep_khong_chua_gia_tri_bi_mat(): void
    {
        $text = json_encode((new DeploymentChecker($this->config()))->check());

        $this->assertStringNotContainsString('khoa-bi-mat-123', $text);
        $this->assertStringNotContainsString('abcdefghijklmnopqrstuvwxyz', $text);
    }
}