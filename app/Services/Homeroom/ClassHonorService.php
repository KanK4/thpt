<?php

namespace App\Services\Homeroom;

use App\Enums\AcademicRating;
use App\Models\Student;

/**
 * Hai danh sách của GVCN, lọc thuần từ các dòng ma trận điểm (ClassScoreMatrixService::build()['rows']):
 * - khen thưởng: kết quả học tập từ mức tối thiểu trở lên, đủ điểm công bố (không tạm tính);
 * - thi lại / rèn luyện hè: kết quả học tập Chưa đạt, kèm các môn dưới ngưỡng đạt hoặc môn nhận xét Chưa đạt.
 * Không đụng CSDL, không kiểm quyền. Điều kiện rèn luyện của khen thưởng chờ nhóm E.
 */
final class ClassHonorService
{
    private const RANK = [
        'chua_dat' => 0,
        'dat' => 1,
        'kha' => 2,
        'tot' => 3,
    ];

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<int, string> $subjects môn tính điểm: id => tên
     * @param array<int, string> $commentSubjects môn nhận xét: id => tên
     * @return array{
     *   honor_rating: AcademicRating,
     *   honors: list<array{student: Student, overall: string, rating: AcademicRating}>,
     *   retake: list<array{student: Student, subjects: list<string>, provisional: bool}>
     * }
     */
    public function build(array $rows, array $subjects, array $commentSubjects): array
    {
        $min = AcademicRating::tryFrom((string) config('grading.honors.min_academic_rating', 'tot')) ?? AcademicRating::Tot;

        $honors = [];
        $retake = [];

        foreach ($rows as $row) {
            /** @var AcademicRating|null $rating */
            $rating = $row['rating'];

            if ($rating === null) {
                continue;
            }

            if (! $row['provisional'] && $row['overall'] !== null && self::RANK[$rating->value] >= self::RANK[$min->value]) {
                $honors[] = ['student' => $row['student'], 'overall' => $row['overall'], 'rating' => $rating];
            }

            if ($rating === AcademicRating::ChuaDat) {
                $names = [];

                foreach ($row['cells'] as $id => $cell) {
                    if ($cell['below'] && isset($subjects[$id])) {
                        $names[] = $subjects[$id];
                    }
                }

                foreach ($row['comments'] as $id => $passed) {
                    if ($passed === false && isset($commentSubjects[$id])) {
                        $names[] = $commentSubjects[$id];
                    }
                }

                $retake[] = ['student' => $row['student'], 'subjects' => $names, 'provisional' => (bool) $row['provisional']];
            }
        }

        usort($honors, fn (array $a, array $b): int => [self::tenths($b['overall']), $a['student']->student_code]
            <=> [self::tenths($a['overall']), $b['student']->student_code]);

        usort($retake, fn (array $a, array $b): int => [count($b['subjects']), $a['student']->student_code]
            <=> [count($a['subjects']), $b['student']->student_code]);

        return ['honor_rating' => $min, 'honors' => $honors, 'retake' => $retake];
    }

    private static function tenths(string $value): int
    {
        return (int) str_replace('.', '', $value);
    }
}
