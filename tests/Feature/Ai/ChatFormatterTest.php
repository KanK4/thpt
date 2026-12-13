<?php

namespace Tests\Feature\Ai;

use App\Support\ChatFormatter;
use Tests\TestCase;

/**
 * Hiển thị câu trả lời của AI: thoát HTML, in đậm, danh sách, số điểm. Không cần CSDL.
 */
class ChatFormatterTest extends TestCase
{
    private function html(string $text): string
    {
        return (string) ChatFormatter::html($text);
    }

    public function test_thoat_html_truoc_khi_dinh_dang(): void
    {
        $html = $this->html('<script>alert(1)</script> **an toan**');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<strong>an toan</strong>', $html);
    }

    public function test_gach_dau_dong_thanh_danh_sach_va_bo_dau_sao(): void
    {
        $html = $this->html("Mo dau\n- **Sinh hoc:** 6,5 diem\n- Toan: 7,1 diem");

        $this->assertStringContainsString('<ul><li><strong>Sinh hoc:</strong> <span class="ai-num">6,5</span> diem</li>', $html);
        $this->assertSame(2, substr_count($html, '<li>'));
        $this->assertStringNotContainsString('**', $html);
    }

    public function test_danh_sach_so_giu_so_bat_dau(): void
    {
        $html = $this->html("1. Mot\n- a\n2. Hai");

        $this->assertStringContainsString('<ol><li>Mot</li></ol>', $html);
        $this->assertStringContainsString('<ol start="2"><li>Hai</li></ol>', $html);
    }

    public function test_ngay_thang_khong_bi_to_nhu_diem(): void
    {
        $this->assertStringNotContainsString('ai-num', $this->html('Hom nay la 13/12/2026.'));
    }

    public function test_tieu_de_va_doan_van(): void
    {
        $html = $this->html("### Ket luan\nDong 1\nDong 2\n\nDoan hai");

        $this->assertStringContainsString('<p><strong>Ket luan</strong></p>', $html);
        $this->assertStringContainsString('<p>Dong 1<br>Dong 2</p>', $html);
        $this->assertStringContainsString('<p>Doan hai</p>', $html);
    }
}