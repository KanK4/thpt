<?php

namespace App\Services\Homeroom;

use App\Enums\AcademicRating;
use LogicException;

/**
 * Xếp loại kết quả học tập của một học sinh trong một học kỳ. Lớp thuần: không đụng CSDL, không kiểm quyền.
 * So sánh bằng số nguyên theo phần mười. Ngưỡng đọc từ config('grading.academic_rating').
 * Môn tính điểm quyết định mức Tốt/Khá/Đạt/Chưa đạt; môn nhận xét Chưa đạt thì hạ bậc (1 môn) hoặc Chưa đạt (từ 2 môn).
 */
final class AcademicClassifier
{
    private readonly int $minSubjects;

    /** @var array<string, array{min: int, strong: int}> */
    private readonly array $levels;

    /** @param array<string, mixed> $config nội dung config('grading.academic_rating') */
    public function __construct(array $config)
    {
        $this->minSubjects = (int) ($config['min_scored_subjects'] ?? 0);

        if ($this->minSubjects < 1) {
            throw new LogicException('Giá trị "min_scored_subjects" phải từ 1 trở lên (config/grading.php, mục academic_rating).');
        }

        $levels = [];
        foreach (['tot', 'kha', 'dat'] as $name) {
            $levels[$name] = [
                'min' => self::tenths($config[$name]['min'] ?? null, "{$name}.min"),
                'strong' => self::tenths($config[$name]['strong'] ?? null, "{$name}.strong"),
            ];
        }
        $this->levels = $levels;
    }

    public static function fromConfig(): self
    {
        return new self(config('grading.academic_rating'));
    }

    /**
     * @param list<string> $averages ĐTB các môn tính điểm, dạng "8.3"
     * @param int $failedComments số môn nhận xét ở mức Chưa đạt
     * @return AcademicRating|null null nếu chưa đủ số môn tính điểm để xếp loại
     */
    public function classify(array $averages, int $failedComments = 0): ?AcademicRating
    {
        if (count($averages) < $this->minSubjects) {
            return null;
        }

        $values = array_map(fn (string $average): int => self::tenths($average, 'average'), $averages);

        $rating = match (true) {
            $this->meets($values, 'tot') => AcademicRating::Tot,
            $this->meets($values, 'kha') => AcademicRating::Kha,
            $this->meets($values, 'dat') => AcademicRating::Dat,
            default => AcademicRating::ChuaDat,
        };

        if ($failedComments >= 2) {
            return AcademicRating::ChuaDat;
        }

        return $failedComments === 1 ? $rating->lowered() : $rating;
    }

    /** @param list<int> $values */
    private function meets(array $values, string $level): bool
    {
        ['min' => $min, 'strong' => $strong] = $this->levels[$level];

        $strongCount = count(array_filter($values, fn (int $value): bool => $value >= $strong));

        return min($values) >= $min && $strongCount >= $this->minSubjects;
    }

    /** Đổi chuỗi một chữ số thập phân ("6.5", "10.0") sang số phần mười. */
    private static function tenths(mixed $value, string $name): int
    {
        if (! is_string($value) || ! preg_match('/^\d+\.\d$/', $value)) {
            throw new LogicException("Giá trị \"{$name}\" phải là chuỗi có đúng 1 chữ số thập phân (config/grading.php, mục academic_rating).");
        }

        return (int) str_replace('.', '', $value);
    }
}