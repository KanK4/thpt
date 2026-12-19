<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Semester;
use App\Services\Ai\AiSettings;
use App\Services\Homeroom\ClassLookupCriteria;
use App\Services\Homeroom\ClassLookupService;
use App\Services\Homeroom\ClassLookupTranslator;
use App\Services\Scores\SemesterResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GVCN tra cứu học sinh lớp chủ nhiệm (nhóm G2). Vai trò do route (EnsureRole), quyền trên từng lớp do
 * can:manageHomeroom,schoolClass. Bộ lọc có cấu trúc đi qua query string và luôn được làm sạch;
 * AI chỉ dịch câu hỏi thành bộ lọc rồi chuyển hướng về trang này, không tự chạy gì (lỗi là ValidationException khóa "lookup").
 */
final class TeacherHomeroomLookupController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly ClassLookupService $lookup,
        private readonly ClassLookupTranslator $translator,
        private readonly AiSettings $ai,
    ) {}

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $input = $request->only(['subject', 'op', 'value', 'rating', 'conduct', 'below_any', 'declined']);
        $result = $this->lookup->search($schoolClass, $semester, $input);

        return view('teacher.homeroom.lookup', [
            'class' => $schoolClass,
            'semesters' => $semesters,
            'semester' => $semester,
            'subjects' => $result['subjects'],
            'criteria' => $result['criteria'],
            'conditions' => $result['criteria']->describe($result['subjects']),
            'rows' => $result['rows'],
            'total' => $result['total'],
            'aiEnabled' => $this->ai->isEnabled($schoolClass->school_id),
            'maxQuestion' => ClassLookupTranslator::QUESTION_MAX,
        ]);
    }

    /** Dịch câu hỏi bằng AI thành bộ lọc rồi chuyển về trang tra cứu kèm bộ lọc (giáo viên kiểm lại và sửa được). */
    public function ask(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        @set_time_limit(60);

        $semester = $this->semesterFromInput($request, $schoolClass);

        $data = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
        ], [], ['question' => 'Câu hỏi']);

        $subjects = $this->lookup->search($schoolClass, $semester, new ClassLookupCriteria())['subjects'];
        $criteria = $this->translator->translate($request->user(), $schoolClass, $subjects, $data['question']);

        return redirect()
            ->route('teacher.homeroom.lookup', ['schoolClass' => $schoolClass, 'semester' => $semester->id] + $criteria->toQuery())
            ->with('status', 'AI hiểu câu hỏi là: '.implode('; ', $criteria->describe($subjects)).'. Hãy kiểm lại bộ lọc bên dưới.')
            ->withInput(['question' => $data['question']]);
    }

    /** Học kỳ gửi lên phải thuộc năm học của lớp, nếu không thì 404. */
    private function semesterFromInput(Request $request, SchoolClass $class): Semester
    {
        $semester = $this->semestersOf($request, $class)->firstWhere('id', $request->integer('semester'));

        abort_if($semester === null, 404);

        return $semester;
    }

    private function semestersOf(Request $request, SchoolClass $class)
    {
        return $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
    }
}
