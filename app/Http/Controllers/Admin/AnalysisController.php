<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicRating;
use App\Enums\ConductLevel;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\Admin\SchoolAnalysisService;
use App\Services\Ai\AiSettings;
use App\Services\Analysis\AiSummaryService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Phân tích học tập toàn trường. Vai trò do route (EnsureRole); chỉ số liệu của trường người đăng nhập. */
final class AnalysisController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $resolver,
        private readonly SchoolAnalysisService $analysis,
    ) {}

    public function index(Request $request, AiSettings $ai): View
    {
        $schoolId = $request->user()->school_id;
        [$semesters, $semester, $grade] = $this->filters($request);
        $data = $semester === null ? null : $this->analysis->build($schoolId, $semester, $grade);

        return view('admin.analysis.index', [
            'semesters' => $semesters,
            'semester' => $semester,
            'grade' => $grade,
            'd' => $data,
            'trend' => $data === null ? [] : $this->analysis->trend($schoolId, $semesters, $grade, $semester->id, $data['average']),
            'aiEnabled' => $ai->isEnabled($schoolId),
        ]);
    }

    public function summary(Request $request, AiSummaryService $summaries): RedirectResponse
    {
        $schoolId = $request->user()->school_id;
        [, $semester, $grade] = $this->filters($request);
        abort_if($semester === null, 404);

        $d = $this->analysis->build($schoolId, $semester, $grade);
        $back = redirect()->route('admin.analysis.index', array_filter(['semester' => $semester->id, 'grade' => $grade]));

        if ($d['average'] === null) {
            return $back->withErrors(['ai' => 'Chưa có điểm đã công bố để tóm tắt.']);
        }

        return $back->with('ai_summary', $summaries->summarize($schoolId, $this->facts($d, $semester, $grade)));
    }

    /** @return array{0: Collection<int, Semester>, 1: ?Semester, 2: ?int} */
    private function filters(Request $request): array
    {
        $semesters = $this->resolver->forSchool($request->user()->school_id);
        $semester = $this->resolver->pick($semesters, (int) $request->input('semester') ?: null);
        $grade = (int) $request->input('grade');

        return [$semesters, $semester, in_array($grade, [10, 11, 12], true) ? $grade : null];
    }

    /**
     * @param array<string, mixed> $d
     * @return list<string>
     */
    private function facts(array $d, Semester $semester, ?int $grade): array
    {
        $facts = [
            'Phạm vi: '.($grade === null ? 'toàn trường' : "khối {$grade}").", học kỳ {$semester->number}.",
            "Sĩ số {$d['students']}, {$d['classCount']} lớp, điểm trung bình {$d['average']}, {$d['atRisk']} học sinh cần quan tâm, {$d['withoutScores']} em chưa có điểm.",
            'Kết quả học tập: '.implode(', ', array_map(fn (AcademicRating $r): string => "{$r->label()} {$d['ratings'][$r->value]}", AcademicRating::cases())).'.',
            'Rèn luyện đã chốt: '.implode(', ', array_map(fn (ConductLevel $c): string => "{$c->label()} {$d['conduct'][$c->value]}", ConductLevel::cases())).'.',
        ];

        foreach ($d['subjects'] as $s) {
            $facts[] = "Môn {$s['name']}: trung bình {$s['average']}, {$s['below_percent']}% dưới ngưỡng đạt.";
        }

        foreach ($d['classes'] as $c) {
            $average = $c['average'] ?? 'chưa có';
            $facts[] = "Lớp {$c['name']}: trung bình {$average}, Tốt và Khá {$c['good_percent']}%, {$c['at_risk']} em cần quan tâm.";
        }

        return $facts;
    }
}
