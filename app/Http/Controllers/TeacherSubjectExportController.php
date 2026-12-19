<?php

namespace App\Http\Controllers;

use App\Enums\SubjectType;
use App\Models\TeachingAssignment;
use App\Services\Homeroom\ClassScoreMatrixService;
use App\Services\Scores\SemesterResolver;
use App\Services\Subject\SubjectExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Giáo viên bộ môn tải CSV điểm môn mình dạy cho một lớp. Vai trò do route (EnsureRole), quyền trên phân công
 * do can:view,assignment (TeachingAssignmentPolicy). Chỉ đọc, chỉ điểm đã công bố, chỉ đúng môn của phân công.
 * Tham số: ?semester= (mặc định do SemesterResolver chọn) hoặc ?period=year.
 */
final class TeacherSubjectExportController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly ClassScoreMatrixService $matrix,
        private readonly SubjectExportService $export,
    ) {}

    public function csv(Request $request, TeachingAssignment $assignment): StreamedResponse
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $class = $assignment->schoolClass;
        $subject = $assignment->subject;

        $semesters = $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $isYear = $request->query('period') === 'year';

        $matrix = $this->matrix->build($class, $isYear ? $semesters->all() : [$semester], $isYear);
        $rows = $this->export->rows($matrix, (int) $subject->id, $subject->type === SubjectType::Commented);

        $name = 'diem-'.(Str::slug($subject->name) ?: 'mon').'-'.(Str::slug((string) $class->name) ?: 'lop')
            .'-'.($isYear ? 'ca-nam' : 'hk'.$semester->number).'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
