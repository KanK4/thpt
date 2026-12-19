<?php

namespace App\Services\Homeroom;

use App\Enums\ConductLevel;
use App\Enums\InsightKind;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use InvalidArgumentException;

/**
 * Tra cứu học sinh của lớp chủ nhiệm theo bộ lọc có cấu trúc (nhóm G2). CHỈ ĐỌC, KHÔNG kiểm quyền
 * (quyền do route can:manageHomeroom,schoolClass). Dùng điểm ĐÃ CÔNG BỐ (ClassScoreMatrixService),
 * số môn giảm điểm (ClassAlertService) và mức rèn luyện (ConductRatingService) của đúng học kỳ đang xem.
 * Không có SQL do người dùng hoặc AI viết: mọi so sánh nằm trong matches().
 */
final class ClassLookupService
{
    /**
     * @param ClassLookupCriteria|array<string, mixed> $criteria bộ lọc, hoặc dữ liệu thô (query string) để lọc sạch theo môn của lớp
     * @return array{subjects: array<int, string>, criteria: ClassLookupCriteria, total: int, rows: list<array<string, mixed>>}
     *         subjects: môn tính điểm của lớp; criteria: bộ lọc đã làm sạch; total: sĩ số; rows: các em khớp theo thứ tự danh sách lớp
     */
    public function search(SchoolClass $class, Semester $semester, ClassLookupCriteria|array $criteria): array
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $matrix = (new ClassScoreMatrixService())->build($class, [$semester], false);

        $declines = [];
        foreach ((new ClassAlertService())->forClass($class, $semester) as $alert) {
            $declines[(int) $alert['student']->id] = count(array_filter(
                $alert['insights'],
                fn ($insight): bool => $insight->kind === InsightKind::Declined,
            ));
        }

        $conduct = [];
        foreach ((new ConductRatingService())->forClass($class, $semester) as $item) {
            $conduct[(int) $item['student']->id] = $item['rating']?->level;
        }

        $subjects = $matrix['subjects'];

        if (is_array($criteria)) {
            $criteria = ClassLookupCriteria::fromArray($criteria, $subjects);
        }

        $rows = [];

        foreach ($matrix['rows'] as $row) {
            $id = (int) $row['student']->id;
            $level = $conduct[$id] ?? null;
            $count = $declines[$id] ?? 0;

            if (! self::matches($row, $count, $level, $criteria)) {
                continue;
            }

            $rows[] = self::present($row, $count, $level, $criteria, $subjects);
        }

        return ['subjects' => $subjects, 'criteria' => $criteria, 'total' => count($matrix['rows']), 'rows' => $rows];
    }

    /**
     * Một em có khớp mọi điều kiện đang bật không (các điều kiện kết hợp bằng "và").
     * Điều kiện theo môn: em chưa có điểm công bố của môn đó thì KHÔNG khớp.
     *
     * @param array<string, mixed> $row dòng của ClassScoreMatrixService::build()['rows']
     */
    public static function matches(array $row, int $declines, ?ConductLevel $conduct, ClassLookupCriteria $criteria): bool
    {
        $cells = $row['cells'] ?? [];

        if ($criteria->subjectId !== null) {
            $cell = $cells[$criteria->subjectId] ?? null;

            if ($cell === null) {
                return false;
            }

            $tenths = (int) round(((float) $cell['average']) * 10);

            $ok = $criteria->op === ClassLookupCriteria::OP_LT
                ? $tenths < $criteria->tenths
                : $tenths >= $criteria->tenths;

            if (! $ok) {
                return false;
            }
        }

        if ($criteria->rating !== null && ($row['rating'] ?? null) !== $criteria->rating) {
            return false;
        }

        if ($criteria->conduct !== null) {
            $current = $conduct?->value ?? ClassLookupCriteria::CONDUCT_NONE;

            if ($current !== $criteria->conduct) {
                return false;
            }
        }

        if ($criteria->belowAny && ! self::anyBelow($cells)) {
            return false;
        }

        if ($criteria->declined && $declines < 1) {
            return false;
        }

        return true;
    }

    /** @param array<int, array<string, mixed>> $cells */
    private static function anyBelow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (($cell['below'] ?? false) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string> $subjects
     * @return array<string, mixed>
     */
    private static function present(array $row, int $declines, ?ConductLevel $conduct, ClassLookupCriteria $criteria, array $subjects): array
    {
        $cells = $row['cells'] ?? [];
        $below = [];

        foreach ($cells as $id => $cell) {
            if (($cell['below'] ?? false) === true && isset($subjects[$id])) {
                $below[] = $subjects[$id].' '.str_replace('.', ',', (string) $cell['average']);
            }
        }

        $subjectAverage = $criteria->subjectId === null
            ? null
            : ($cells[$criteria->subjectId]['average'] ?? null);

        /** @var Student $student */
        $student = $row['student'];

        return [
            'student' => $student,
            'overall' => $row['overall'] ?? null,
            'provisional' => (bool) ($row['provisional'] ?? false),
            'rating' => $row['rating'] ?? null,
            'conduct' => $conduct,
            'subject_average' => $subjectAverage,
            'below' => $below,
            'declines' => $declines,
        ];
    }
}
