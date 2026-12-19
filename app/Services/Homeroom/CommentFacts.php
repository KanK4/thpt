<?php

namespace App\Services\Homeroom;

use App\Enums\ConductLevel;
use LogicException;

/**
 * Chuyển một dòng của ClassScoreMatrixService::build()['rows'] thành MỘT DÒNG VĂN BẢN ẨN DANH để gửi AI:
 * không họ tên, không mã học sinh, chỉ điểm, xếp loại, tên môn. Lớp thuần: không đụng CSDL, không kiểm quyền.
 * Ngưỡng "môn nổi bật" lấy từ config('grading.academic_rating.tot.strong'), so sánh bằng số phần mười.
 */
final class CommentFacts
{
    private const STRONG_LIMIT = 2;

    /**
     * @param array<string, mixed> $row dòng của ma trận điểm (cells, comments, overall, provisional, rating)
     * @param array<int, string> $subjects môn tính điểm: id => tên
     * @param array<int, string> $commentSubjects môn nhận xét: id => tên
     * @param int $declines số môn giảm điểm so với học kỳ trước (từ ClassAlertService)
     * @return string|null null nếu em chưa có điểm đã công bố để nhận xét
     */
    public static function describe(array $row, array $subjects, array $commentSubjects, int $declines, ?ConductLevel $conduct): ?string
    {
        $cells = $row['cells'] ?? [];

        if ($cells === [] || ($row['overall'] ?? null) === null) {
            return null;
        }

        $strongTenths = self::tenths((string) config('grading.academic_rating.tot.strong'));

        $strong = [];
        $weak = [];

        foreach ($cells as $id => $cell) {
            if (! isset($subjects[$id])) {
                continue;
            }

            $tenths = self::tenths($cell['average']);
            $label = $subjects[$id].' '.self::vn($cell['average']);

            if ($cell['below']) {
                $weak[] = [$tenths, $label];
            } elseif ($tenths >= $strongTenths) {
                $strong[] = [$tenths, $label];
            }
        }

        usort($strong, fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
        usort($weak, fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $failedComments = [];
        foreach ($row['comments'] ?? [] as $id => $passed) {
            if ($passed === false && isset($commentSubjects[$id])) {
                $failedComments[] = $commentSubjects[$id];
            }
        }

        $parts = [
            'ĐTB chung '.self::vn((string) $row['overall']).(($row['provisional'] ?? false) ? ' (có môn tạm tính)' : ''),
            'kết quả học tập: '.(isset($row['rating']) ? $row['rating']->label() : 'chưa xếp loại'),
            'môn nổi bật: '.($strong === [] ? 'không có' : implode(', ', array_column(array_slice($strong, 0, self::STRONG_LIMIT), 1))),
            'môn dưới mức đạt: '.($weak === [] ? 'không có' : implode(', ', array_column($weak, 1))),
            'số môn giảm điểm so với học kỳ trước: '.$declines,
            'môn nhận xét chưa đạt: '.($failedComments === [] ? 'không có' : implode(', ', $failedComments)),
            'rèn luyện: '.($conduct?->label() ?? 'chưa đánh giá'),
        ];

        return implode('; ', $parts);
    }

    private static function vn(string $number): string
    {
        return str_replace('.', ',', $number);
    }

    private static function tenths(string $value): int
    {
        if (! preg_match('/^\d+\.\d$/', $value)) {
            throw new LogicException("Điểm \"{$value}\" phải có đúng 1 chữ số thập phân.");
        }

        return (int) str_replace('.', '', $value);
    }
}
