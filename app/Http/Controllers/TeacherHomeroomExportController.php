<?php

namespace App\Http\Controllers;

use App\Enums\ConductLevel;
use App\Models\ConductRating;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Homeroom\ClassExportService;
use App\Services\Homeroom\ClassScoreMatrixService;
use App\Services\Homeroom\ClassXlsxService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GVCN xuất bảng điểm lớp ra CSV và in phiếu điểm cá nhân (trang in của trình duyệt). Vai trò do route (EnsureRole),
 * quyền trên từng lớp do can:manageHomeroom,schoolClass. Chỉ điểm đã công bố; rèn luyện chỉ hiện khi đã chốt.
 */
final class TeacherHomeroomExportController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly ClassScoreMatrixService $matrix,
        private readonly ClassExportService $export,
    ) {}

    /** CSV bảng điểm lớp: cùng tham số với trang bảng điểm (?semester= hoặc ?period=year, ?subject=). */
    public function scoresCsv(Request $request, SchoolClass $schoolClass): StreamedResponse
    {
        [$semesters, $semester, $isYear] = $this->period($request, $schoolClass);

        $matrix = $this->matrix->build($schoolClass, $isYear ? $semesters->all() : [$semester], $isYear);
        $rows = $this->export->rows($matrix, $request->integer('subject'));

        $name = $this->fileName($schoolClass, $semester, $isYear, 'csv');

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel (.xlsx) bảng điểm lớp, cùng tham số với CSV. Chưa cài thư viện hoặc extension thì quay lại trang trước kèm lời báo. */
    public function scoresXlsx(Request $request, SchoolClass $schoolClass, ClassXlsxService $xlsx): StreamedResponse|RedirectResponse
    {
        if (! ClassXlsxService::available()) {
            return back()->withErrors(['xlsx' => 'Máy chủ chưa cài thư viện xuất Excel (phpoffice/phpspreadsheet và extension zip, gd). Bạn có thể tải CSV thay thế.']);
        }

        [$semesters, $semester, $isYear] = $this->period($request, $schoolClass);

        $matrix = $this->matrix->build($schoolClass, $isYear ? $semesters->all() : [$semester], $isYear);
        $rows = $this->export->rows($matrix, $request->integer('subject'), false);
        $title = 'Lớp '.$schoolClass->name.' '.($isYear ? 'cả năm' : 'HK'.$semester->number);

        return response()->streamDownload(function () use ($xlsx, $rows, $title): void {
            $xlsx->write($rows, $title);
        }, $this->fileName($schoolClass, $semester, $isYear, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Phiếu điểm cá nhân của một học sinh trong lớp (học kỳ hoặc cả năm), thiết kế để in. */
    public function reportCard(Request $request, SchoolClass $schoolClass, int $studentId): View
    {
        [$semesters, $semester, $isYear] = $this->period($request, $schoolClass);

        $matrix = $this->matrix->build($schoolClass, $isYear ? $semesters->all() : [$semester], $isYear);
        $row = collect($matrix['rows'])->first(fn (array $item): bool => (int) $item['student']->id === $studentId);

        abort_if($row === null, 404);

        return view('teacher.homeroom.report-card', [
            'class' => $schoolClass,
            'semesters' => $semesters,
            'semester' => $semester,
            'isYear' => $isYear,
            'student' => $row['student'],
            'row' => $row,
            'subjects' => $matrix['subjects'],
            'commentSubjects' => $matrix['comment_subjects'],
            'conduct' => $this->conduct($studentId, $semesters, $semester, $isYear),
            'printedAt' => now(),
        ]);
    }

    /**
     * Rèn luyện đã chốt: học kỳ đang xem, hoặc cả năm khi cả hai học kỳ đã chốt. Chưa chốt thì null.
     *
     * @param Collection<int, Semester> $semesters
     */
    private function conduct(int $studentId, Collection $semesters, Semester $semester, bool $isYear): ?array
    {
        $ratings = ConductRating::query()
            ->where('student_id', $studentId)
            ->whereIn('semester_id', $semesters->pluck('id')->all())
            ->whereNotNull('published_at')
            ->get()
            ->keyBy('semester_id');

        if (! $isYear) {
            $rating = $ratings->get($semester->id);

            return $rating === null ? null : ['label' => $rating->level->label(), 'note' => $rating->note];
        }

        $first = $ratings->get($semesters->firstWhere('number', 1)?->id);
        $second = $ratings->get($semesters->firstWhere('number', 2)?->id);

        if ($first === null || $second === null) {
            return null;
        }

        return ['label' => ConductLevel::forYear($first->level, $second->level)->label(), 'note' => null];
    }

    private function fileName(SchoolClass $class, Semester $semester, bool $isYear, string $extension): string
    {
        return 'bang-diem-'.preg_replace('/[^A-Za-z0-9]+/', '-', (string) $class->name).'-'.($isYear ? 'ca-nam' : 'hk'.$semester->number).'.'.$extension;
    }

    /** @return array{0: Collection<int, Semester>, 1: Semester, 2: bool} */
    private function period(Request $request, SchoolClass $class): array
    {
        $semesters = $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        return [$semesters, $semester, $request->query('period') === 'year'];
    }
}
