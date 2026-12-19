<?php

namespace App\Services\Teaching;

use App\Enums\ScoreStatus;
use App\Enums\SubjectType;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Scores\ScoreSheetService;
use App\Services\Subject\SubjectStatsService;
use Illuminate\Support\Collection;

/**
 * Tiến độ nhập và công bố điểm của từng phân công (lớp + môn) của MỘT giáo viên trong một học kỳ,
 * và so sánh các lớp mà giáo viên đó dạy cùng một môn. Chỉ đọc, KHÔNG kiểm quyền: chỉ truyền giáo viên
 * của chính người đăng nhập (route không có id giáo viên). So sánh chỉ dùng điểm ĐÃ CÔNG BỐ (SubjectStatsService);
 * tiến độ đếm cả điểm nháp vì đó là việc của chính giáo viên nhập.
 */
final class TeacherProgressService
{
    public function __construct(
        private readonly ?ScoreSheetService $sheets = null,
        private readonly ?SubjectStatsService $stats = null,
    ) {}

    /**
     * @param Collection<int, Semester> $semesters các học kỳ của năm học hiện tại của trường
     * @return array{
     *     progress: list<array<string, mixed>>,
     *     totals: array{published: int, draft: int, empty: int},
     *     comparison: list<array{subject: string, rows: list<array<string, mixed>>}>
     * }
     */
    public function build(Teacher $teacher, Semester $semester, Collection $semesters): array
    {
        $assignments = $teacher->teachingAssignments()
            ->whereHas('schoolClass.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['schoolClass', 'subject'])
            ->get()
            ->sortBy(fn (TeachingAssignment $item): string => $item->schoolClass->name.'|'.$item->subject->name)
            ->values();

        $sheets = $this->sheets ?? new ScoreSheetService();
        $progress = [];

        foreach ($assignments as $assignment) {
            $progress[] = $this->progressRow($assignment, $semester, $sheets);
        }

        $totals = ['published' => 0, 'draft' => 0, 'empty' => 0];

        foreach ($progress as $row) {
            if ($row['kind'] === 'score') {
                $totals['published'] += $row['published'];
                $totals['draft'] += $row['draft'];
                $totals['empty'] += $row['empty'];
            }
        }

        return [
            'progress' => $progress,
            'totals' => $totals,
            'comparison' => $this->comparison($assignments, $semester, $semesters),
        ];
    }

    /** @return array<string, mixed> */
    private function progressRow(TeachingAssignment $assignment, Semester $semester, ScoreSheetService $sheets): array
    {
        $class = $assignment->schoolClass;

        $row = [
            'assignment' => $assignment,
            'class' => (string) $class->name,
            'subject' => (string) $assignment->subject->name,
            'kind' => 'none',
            'students' => 0,
            'columns' => 0,
            'expected' => 0,
            'published' => 0,
            'draft' => 0,
            'empty' => 0,
            'entered_percent' => 0,
            'published_percent' => 0,
            'locked' => $semester->isLocked(),
        ];

        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            return $row;
        }

        $sheet = $sheets->build($assignment, $semester);
        $row['students'] = $sheet->students->count();

        if (! $sheet->scorable) {
            return $row;
        }

        $published = 0;
        $draft = 0;

        foreach ($sheet->scores as $cells) {
            foreach ($cells as $score) {
                $score->status === ScoreStatus::Published ? $published++ : $draft++;
            }
        }

        $columns = $sheet->regularColumns + 2; // các cột TX, cộng GK và CK
        $expected = $row['students'] * $columns;

        return [
            'kind' => 'score',
            'columns' => $columns,
            'expected' => $expected,
            'published' => $published,
            'draft' => $draft,
            'empty' => max(0, $expected - $published - $draft),
            'entered_percent' => self::percent($published + $draft, $expected),
            'published_percent' => self::percent($published, $expected),
        ] + $row;
    }

    /**
     * Các môn tính điểm mà giáo viên dạy từ hai lớp trở lên: mỗi lớp một dòng, lớp ĐTB cao nhất xếp trước.
     *
     * @param Collection<int, TeachingAssignment> $assignments
     * @param Collection<int, Semester> $semesters
     * @return list<array{subject: string, rows: list<array<string, mixed>>}>
     */
    private function comparison(Collection $assignments, Semester $semester, Collection $semesters): array
    {
        $groups = [];

        foreach ($assignments as $assignment) {
            if ($assignment->subject->type === SubjectType::Commented
                || (int) $assignment->schoolClass->academic_year_id !== (int) $semester->academic_year_id) {
                continue;
            }

            $groups[(int) $assignment->subject_id][] = $assignment;
        }

        $stats = $this->stats ?? new SubjectStatsService();
        $result = [];

        foreach ($groups as $list) {
            if (count($list) < 2) {
                continue;
            }

            $rows = [];

            foreach ($list as $assignment) {
                $classSemesters = $semesters
                    ->where('academic_year_id', $assignment->schoolClass->academic_year_id)
                    ->sortBy('number')
                    ->values();

                $data = $stats->build($assignment, $semester, $classSemesters);

                $rows[] = [
                    'assignment' => $assignment,
                    'class' => (string) $assignment->schoolClass->name,
                    'average' => $data['average'],
                    'provisional' => (bool) $data['provisional'],
                    'scored' => (int) $data['scored_count'],
                    'students' => (int) $data['student_count'],
                    'below' => (int) $data['below_count'],
                    'below_percent' => self::percent((int) $data['below_count'], (int) $data['scored_count']),
                ];
            }

            usort($rows, fn (array $a, array $b): int => [self::tenths($b['average']), $a['class']]
                <=> [self::tenths($a['average']), $b['class']]);

            $result[] = ['subject' => (string) $list[0]->subject->name, 'rows' => $rows];
        }

        usort($result, fn (array $a, array $b): int => strcmp($a['subject'], $b['subject']));

        return $result;
    }

    private static function percent(int $part, int $whole): int
    {
        return $whole === 0 ? 0 : (int) round($part * 100 / $whole);
    }

    /** Điểm dạng "7.5" đổi sang số phần mười; chưa có điểm thì -1 để xếp cuối. */
    private static function tenths(?string $value): int
    {
        return $value === null ? -1 : (int) str_replace('.', '', $value);
    }
}
