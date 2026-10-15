<?php

namespace App\Services\Grading;

use InvalidArgumentException;
use LogicException;

/**
 * NƠI DUY NHẤT tính điểm trung bình trong hệ thống.
 *
 * - Hệ số, số cột điểm thường xuyên, trọng số cả năm đọc từ config/grading.php.
 * - Tính bằng SỐ NGUYÊN (điểm quy về phần trăm: 7,5 = 750 / 100), không dùng số thực,
 *   nên không có sai số kiểu 8,25 thành 8,2.
 * - Kết quả trả về là chuỗi một chữ số thập phân, ví dụ "8.3" (cùng kiểu với cột decimal trong CSDL).
 * - Lớp này KHÔNG tự lọc trạng thái điểm: người gọi chỉ được truyền vào điểm đã công bố (published).
 */
final class GradeCalculator
{
    /** @param array<string, mixed> $config nội dung config/grading.php */
    public function __construct(private readonly array $config)
    {
        if (($config['decimals'] ?? null) !== 1 || ($config['rounding'] ?? null) !== 'half_up') {
            throw new LogicException('GradeCalculator hiện chỉ hỗ trợ làm tròn nửa lên, 1 chữ số thập phân (config/grading.php).');
        }
    }

    public static function fromConfig(): self
    {
        return new self(config('grading'));
    }

    /** Số cột điểm thường xuyên mỗi học kỳ theo số tiết cả năm của môn. */
    public function regularCount(int $periodsPerYear): int
    {
        foreach ($this->config['regular_count_by_periods'] as $rule) {
            if ($rule['max_periods'] === null || $periodsPerYear <= $rule['max_periods']) {
                return $rule['count'];
            }
        }

        throw new LogicException('config/grading.php thiếu dòng cuối có max_periods = null.');
    }

    /**
     * ĐTB môn học kỳ CHÍNH THỨC = (tổng TX + 2 x GK + 3 x CK) / (số TX + 5).
     * Trả về null nếu thiếu điểm giữa kỳ, cuối kỳ, không có điểm TX,
     * hoặc (khi biết $expectedRegular) chưa đủ số cột TX.
     *
     * @param list<string|int|float> $regular
     */
    public function semesterAverage(array $regular, string|int|float|null $midterm, string|int|float|null $final, ?int $expectedRegular = null): ?string
    {
        if ($regular === [] || $midterm === null || $final === null) {
            return null;
        }
        if ($expectedRegular !== null && count($regular) < $expectedRegular) {
            return null;
        }

        return $this->weighted($regular, $midterm, $final);
    }

    /**
     * ĐTB TẠM TÍNH: dùng những điểm đã có, trọng số lấy theo từng loại điểm.
     * Khi đủ điểm thì ra đúng bằng semesterAverage.
     *
     * @param list<string|int|float> $regular
     */
    public function provisionalAverage(array $regular, string|int|float|null $midterm, string|int|float|null $final): ?string
    {
        if ($regular === [] && $midterm === null && $final === null) {
            return null;
        }

        return $this->weighted($regular, $midterm, $final);
    }

    /** ĐTB môn cả năm = (HK1 x 1 + HK2 x 2) / 3. Thiếu một học kỳ thì null. */
    public function yearAverage(string|int|float|null $semester1, string|int|float|null $semester2): ?string
    {
        if ($semester1 === null || $semester2 === null) {
            return null;
        }

        return $this->weightedTenths([
            [$this->toHundredths($semester1), $this->config['year_weights']['semester_1']],
            [$this->toHundredths($semester2), $this->config['year_weights']['semester_2']],
        ]);
    }

    /**
     * ĐTB chung = trung bình cộng các ĐTB môn tính điểm (mọi môn hệ số như nhau).
     *
     * @param list<string|int|float> $subjectAverages
     */
    public function overallAverage(array $subjectAverages): ?string
    {
        if ($subjectAverages === []) {
            return null;
        }

        return $this->weightedTenths(array_map(fn ($v) => [$this->toHundredths($v), 1], $subjectAverages));
    }

    /**
     * Tổng điểm các môn trong tổ hợp (Điểm tổ hợp tham khảo, tối đa 30).
     *
     * @param list<string|int|float> $subjectAverages
     */
    public function combinationTotal(array $subjectAverages): string
    {
        $sum = array_sum(array_map(fn ($v) => $this->toHundredths($v), $subjectAverages));

        return $this->formatTenths($this->roundHalfUp($sum, 10));
    }

    /** @param list<string|int|float> $regular */
    private function weighted(array $regular, string|int|float|null $midterm, string|int|float|null $final): string
    {
        $w = $this->config['weights'];
        $items = array_map(fn ($s) => [$this->toHundredths($s), $w['TX']], $regular);
        if ($midterm !== null) {
            $items[] = [$this->toHundredths($midterm), $w['GK']];
        }
        if ($final !== null) {
            $items[] = [$this->toHundredths($final), $w['CK']];
        }

        return $this->weightedTenths($items);
    }

    /** @param list<array{0:int,1:int}> $items mỗi phần tử: [điểm theo phần trăm, hệ số] */
    private function weightedTenths(array $items): string
    {
        $sum = 0;
        $weights = 0;
        foreach ($items as [$hundredths, $weight]) {
            $sum += $hundredths * $weight;
            $weights += $weight;
        }

        // sum / weights (phần trăm) -> chia 10 để ra phần mười, làm tròn nửa lên
        return $this->formatTenths($this->roundHalfUp($sum, $weights * 10));
    }

    /** Làm tròn nửa lên của $numerator / $denominator (số nguyên không âm). */
    private function roundHalfUp(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }

    private function formatTenths(int $tenths): string
    {
        return sprintf('%d.%d', intdiv($tenths, 10), $tenths % 10);
    }

    /** Đổi điểm ("7.5", 7.5, 8) sang số nguyên theo phần trăm (750), có kiểm tra thang điểm. */
    private function toHundredths(string|int|float $value): int
    {
        $text = trim(is_float($value) ? number_format($value, 2, '.', '') : (string) $value);

        if (! preg_match('/^(\d{1,2})(?:\.(\d{1,2}))?$/', $text, $m)) {
            throw new InvalidArgumentException("Điểm không hợp lệ: \"$text\".");
        }

        $hundredths = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
        if ($hundredths < (int) $this->config['scale']['min'] * 100 || $hundredths > (int) $this->config['scale']['max'] * 100) {
            throw new InvalidArgumentException("Điểm ngoài thang điểm: \"$text\".");
        }

        return $hundredths;
    }
}
