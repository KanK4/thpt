<?php

namespace App\Http\Controllers;

use App\Enums\AcademicRating;
use App\Models\SchoolClass;
use App\Services\Analysis\AiSummaryService;
use App\Services\Homeroom\ClassAlertService;
use App\Services\Homeroom\ClassReportService;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** AI tóm tắt lớp chủ nhiệm. Quyền do route (can:manageHomeroom,schoolClass). Chỉ gửi số liệu tổng hợp. */
final class TeacherHomeroomSummaryController extends Controller
{
    public function __invoke(
        Request $request,
        SchoolClass $schoolClass,
        SemesterResolver $resolver,
        ClassReportService $reports,
        ClassAlertService $alerts,
        AiSummaryService $summaries,
    ): RedirectResponse {
        $semesters = $resolver->forSchool($schoolClass->school_id)
            ->where('academic_year_id', $schoolClass->academic_year_id)
            ->values();
        $semester = $resolver->pick($semesters, (int) $request->input('semester') ?: null);
        abort_if($semester === null, 404);

        $summary = $reports->build($schoolClass, $semester)['summary'];
        $back = redirect()->route('teacher.homeroom.show', ['schoolClass' => $schoolClass, 'semester' => $semester->id]);

        if ($summary['class_average'] === null) {
            return $back->withErrors(['ai' => 'Chưa có điểm đã công bố để tóm tắt.']);
        }

        $list = $alerts->forClass($schoolClass, $semester);
        $reasons = [];
        foreach ($list as $alert) {
            foreach ($alert['insights'] as $insight) {
                $key = $insight->kind->label().' ở môn '.$insight->subjectName;
                $reasons[$key] = ($reasons[$key] ?? 0) + 1;
            }
        }
        arsort($reasons);

        $facts = [
            "Phạm vi: lớp {$schoolClass->name}, học kỳ {$semester->number}.",
            "Sĩ số {$summary['student_count']}, điểm trung bình lớp {$summary['class_average']}, ".count($list)." học sinh cần quan tâm, {$summary['below_pass_students']} em có môn dưới ngưỡng đạt.",
            'Kết quả học tập: '.implode(', ', array_map(fn (AcademicRating $r): string => "{$r->label()} {$summary['distribution'][$r->value]}", AcademicRating::cases())).'.',
        ];
        foreach (array_slice($reasons, 0, 10, true) as $reason => $count) {
            $facts[] = "{$reason}: {$count} em.";
        }

        return $back->with('ai_summary', $summaries->summarize($schoolClass->school_id, $facts));
    }
}
