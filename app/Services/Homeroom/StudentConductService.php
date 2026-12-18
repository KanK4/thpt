<?php

namespace App\Services\Homeroom;

use App\Enums\ConductLevel;
use App\Models\ConductRating;
use App\Models\Semester;
use App\Models\Student;

/**
 * Kết quả rèn luyện mà HỌC SINH / PHỤ HUYNH được xem: chỉ đánh giá GVCN đã chốt (published_at có giá trị).
 * Chỉ đọc, KHÔNG kiểm quyền (quyền xem hồ sơ do route can:view,student).
 *
 * forStudent trả mảng luôn đủ khóa:
 * - semester_label: "Học kỳ 1 · 2026-2027" của kỳ đang xem, hoặc null nếu chưa có đánh giá nào được chốt;
 * - rating: ['level' => 'tot'|..., 'label' => 'Tốt', 'note' => ?string] của kỳ đó, null nếu kỳ đó chưa chốt;
 * - year: ['year_name' => '2026-2027', 'level' => ..., 'label' => ...] khi CẢ HAI học kỳ của năm đã chốt, ngược lại null.
 *
 * Kỳ đang xem: $semesterId nếu thuộc trường của học sinh, không thì kỳ mới nhất có đánh giá đã chốt.
 */
final class StudentConductService
{
    /**
     * @return array{
     *     semester_label: string|null,
     *     rating: array{level: string, label: string, note: string|null}|null,
     *     year: array{year_name: string, level: string, label: string}|null
     * }
     */
    public function forStudent(Student $student, ?int $semesterId = null): array
    {
        $ratings = ConductRating::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->with('semester.academicYear')
            ->get();

        $chosen = null;
        if ($semesterId !== null) {
            $chosen = Semester::query()
                ->with('academicYear')
                ->where('school_id', $student->school_id)
                ->find($semesterId);
        }

        if ($chosen === null) {
            $latest = $ratings->sortByDesc(fn (ConductRating $rating) => $rating->semester->start_date)->first();
            $chosen = $latest?->semester;
        }

        if ($chosen === null) {
            return ['semester_label' => null, 'rating' => null, 'year' => null];
        }

        $yearName = (string) $chosen->academicYear->name;
        $current = $ratings->firstWhere('semester_id', $chosen->id);

        return [
            'semester_label' => "Học kỳ {$chosen->number} · {$yearName}",
            'rating' => $current === null ? null : [
                'level' => $current->level->value,
                'label' => $current->level->label(),
                'note' => $current->note,
            ],
            'year' => $this->year($ratings->filter(
                fn (ConductRating $rating): bool => (int) $rating->semester->academic_year_id === (int) $chosen->academic_year_id,
            ), $yearName),
        ];
    }

    /** @param iterable<ConductRating> $inYear đánh giá đã chốt của đúng năm học đang xem */
    private function year(iterable $inYear, string $yearName): ?array
    {
        $first = null;
        $second = null;
        foreach ($inYear as $rating) {
            if ((int) $rating->semester->number === 1) {
                $first = $rating;
            } elseif ((int) $rating->semester->number === 2) {
                $second = $rating;
            }
        }

        if ($first === null || $second === null) {
            return null;
        }

        $level = ConductLevel::forYear($first->level, $second->level);

        return ['year_name' => $yearName, 'level' => $level->value, 'label' => $level->label()];
    }
}
