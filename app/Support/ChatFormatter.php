<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Biến câu trả lời của AI (có thể lẫn ký hiệu markdown) thành HTML an toàn:
 * thoát HTML trước, rồi mới đổi **đậm**, gạch đầu dòng, danh sách số, tiêu đề # và số điểm.
 */
final class ChatFormatter
{
    public static function html(string $text): HtmlString
    {
        $out = [];
        $para = [];
        $tag = null;
        $items = [];
        $start = 1;

        $flushPara = function () use (&$out, &$para): void {
            if ($para !== []) {
                $out[] = '<p>'.implode('<br>', $para).'</p>';
                $para = [];
            }
        };

        $flushList = function () use (&$out, &$tag, &$items, &$start): void {
            if ($tag === null) {
                return;
            }

            $attr = $tag === 'ol' && $start > 1 ? ' start="'.$start.'"' : '';
            $out[] = '<'.$tag.$attr.'>'.implode('', array_map(fn (string $item): string => '<li>'.$item.'</li>', $items)).'</'.$tag.'>';
            $tag = null;
            $items = [];
            $start = 1;
        };

        foreach (preg_split('/\R/u', trim($text)) ?: [] as $raw) {
            $line = trim($raw);

            if ($line === '') {
                $flushPara();
                $flushList();
            } elseif (preg_match('/^[-*•]\s+(.+)$/u', $line, $m)) {
                $flushPara();
                if ($tag !== 'ul') {
                    $flushList();
                    $tag = 'ul';
                }
                $items[] = self::inline($m[1]);
            } elseif (preg_match('/^(\d{1,3})[.)]\s+(.+)$/u', $line, $m)) {
                $flushPara();
                if ($tag !== 'ol') {
                    $flushList();
                    $tag = 'ol';
                    $start = (int) $m[1];
                }
                $items[] = self::inline($m[2]);
            } elseif (preg_match('/^#{1,6}\s+(.+)$/u', $line, $m)) {
                $flushPara();
                $flushList();
                $out[] = '<p><strong>'.self::inline($m[1]).'</strong></p>';
            } else {
                $flushList();
                $para[] = self::inline($line);
            }
        }

        $flushPara();
        $flushList();

        return new HtmlString(implode('', $out));
    }

    private static function inline(string $text): string
    {
        $safe = e($text);
        $safe = preg_replace('/\*\*(.+?)\*\*/us', '<strong>$1</strong>', $safe) ?? $safe;
        $safe = preg_replace('/(?<![\d,.])(\d{1,2},\d{1,2})(?![\d,])/u', '<span class="ai-num">$1</span>', $safe) ?? $safe;

        return str_replace(['**', '`'], '', $safe);
    }
}