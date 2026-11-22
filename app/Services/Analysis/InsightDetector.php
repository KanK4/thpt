<?php

namespace App\Services\Analysis;

use App\Enums\InsightKind;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\SubjectAverage;
use LogicException;

/**
 * Tìm những môn cần quan tâm trong một học kỳ, từ kết quả của StudentReportService
 * (chỉ điểm đã công bố). Lớp thuần: không đụng CSDL, không kiểm quyền.
 * Ngưỡng đọc từ config('grading.analysis'); so sánh bằng số nguyên theo phần mười.
 * Mỗi môn tối đa một điều cần quan tâm, theo thứ tự ưu tiên: dưới mức đạt, giảm điểm, gần mức đạt.
 */
final class InsightDetector
{
    private readonly int $declineTenths;

    private readonly int $passTenths;

    private readonly int $marginTenths;

    /** @param array<string, mixed> $config nội dung config('grading.analysis') */
    public function __construct(array $config)
    {
        $this->declineTenths = self::tenths($config['decline_threshold'] ?? null, 'decline_threshold');
        $this->passTenths = self::tenths($config['pass_score'] ?? null, 'pass_score');
        $this->marginTenths = self::tenths($config['near_pass_margin'] ?? null, 'near_pass_margin');
    }

    public static function fromConfig(): self
    {
        return new self(config('grading.analysis'));
    }

    /**
     * @param SemesterReport|null $previous kỳ liền trước có điểm (null nếu không có)
     * @return list<Insight> môn nặng nhất trước, cùng mức thì theo tên môn
     */
    public function detect(SemesterReport $current, ?SemesterReport $previous = null): array
    {
        $before = [];
        foreach ($previous?->subjects ?? [] as $subject) {
            $before[$subject->subjectId] = $subject;
        }

        $insights = [];

        foreach ($current->subjects as $subject) {
            $old = $before[$subject->subjectId] ?? null;
            $kind = $this->classify($subject, $old);

            if ($kind === null) {
                continue;
            }

            $insights[] = new Insight(
                $kind,
                $subject->subjectId,
                $subject->subjectName,
                $subject->average,
                $old?->average,
                $subject->provisional || ($kind === InsightKind::Declined && ($old?->provisional ?? false)),
            );
        }

        usort(
            $insights,
            fn (Insight $a, Insight $b): int => [$a->kind->priority(), $a->subjectName] <=> [$b->kind->priority(), $b->subjectName],
        );

        return $insights;
    }

    private function classify(SubjectAverage $subject, ?SubjectAverage $old): ?InsightKind
    {
        $now = self::tenths($subject->average, 'average');

        if ($now < $this->passTenths) {
            return InsightKind::BelowPass;
        }

        if ($old !== null && self::tenths($old->average, 'average') - $now >= $this->declineTenths) {
            return InsightKind::Declined;
        }

        if ($now < $this->passTenths + $this->marginTenths) {
            return InsightKind::NearPass;
        }

        return null;
    }

    /** Đổi chuỗi một chữ số thập phân ("0.5", "5.0", "8.3") sang số phần mười (5, 50, 83). */
    private static function tenths(mixed $value, string $name): int
    {
        if (! is_string($value) || ! preg_match('/^\d+\.\d$/', $value)) {
            throw new LogicException("Giá trị \"{$name}\" phải là chuỗi có đúng 1 chữ số thập phân (config/grading.php, mục analysis).");
        }

        return (int) str_replace('.', '', $value);
    }
}