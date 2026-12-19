<?php

namespace App\Http\Controllers;

use App\Services\Scores\SemesterResolver;
use App\Services\Teaching\TeacherProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tiến độ nhập, công bố điểm và so sánh các lớp cùng môn của chính giáo viên đăng nhập (không có id giáo viên trên URL
 * nên không xem được của người khác). Vai trò do route (EnsureRole::allow(Role::Teacher)). Chỉ đọc.
 */
final class TeacherProgressController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly TeacherProgressService $progress,
    ) {}

    public function index(Request $request): View
    {
        $teacher = $request->user()->teacher;

        abort_if($teacher === null, 403);

        $semesters = $this->semesters->forSchool($request->user()->school_id);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        return view('teacher.progress.index', [
            'teacher' => $teacher,
            'semesters' => $semesters,
            'semester' => $semester,
            'data' => $this->progress->build($teacher, $semester, $semesters),
        ]);
    }
}
