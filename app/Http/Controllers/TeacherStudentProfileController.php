<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Services\Scores\SemesterResolver;
use App\Services\Teaching\StudentProfileService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hồ sơ một học sinh cho giáo viên. Vai trò do route (EnsureRole); quyền do route:
 * GVCN là can:manageHomeroom,schoolClass (xem đủ), giáo viên bộ môn là can:view,assignment (chỉ phần môn mình dạy).
 * Học sinh phải đang học đúng lớp của route, nếu không thì 404. Học kỳ chỉ nhận trong năm học của lớp.
 */
final class TeacherStudentProfileController extends Controller
{
    public function __construct(
        private readonly SemesterResolver $semesters,
        private readonly StudentProfileService $profiles,
    ) {}

    public function homeroom(Request $request, SchoolClass $schoolClass, int $studentId): View
    {
        $semesters = $this->semestersOf($request, $schoolClass);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $student = $this->profiles->findStudent($schoolClass, $studentId);

        abort_if($student === null, 404);

        return view('teacher.student.profile', [
            'mode' => 'homeroom',
            'class' => $schoolClass,
            'student' => $student,
            'subject' => null,
            'semesters' => $semesters,
            'semester' => $semester,
            'profile' => $this->profiles->homeroom($schoolClass, $student, $semester, $semesters),
            'routeName' => 'teacher.homeroom.student',
            'routeParams' => ['schoolClass' => $schoolClass, 'studentId' => $student->id],
            'backUrl' => route('teacher.homeroom.show', ['schoolClass' => $schoolClass, 'semester' => $semester->id]),
            'backLabel' => 'Về lớp chủ nhiệm',
        ]);
    }

    public function subject(Request $request, TeachingAssignment $assignment, int $studentId): View
    {
        $assignment->loadMissing(['schoolClass', 'subject']);

        $class = $assignment->schoolClass;
        $semesters = $this->semestersOf($request, $class);
        $semester = $this->semesters->pick($semesters, $request->integer('semester') ?: null);

        abort_if($semester === null, 404);

        $student = $this->profiles->findStudent($class, $studentId);

        abort_if($student === null, 404);

        return view('teacher.student.profile', [
            'mode' => 'subject',
            'class' => $class,
            'student' => $student,
            'subject' => $assignment->subject,
            'semesters' => $semesters,
            'semester' => $semester,
            'profile' => $this->profiles->subject($assignment, $student, $semester),
            'routeName' => 'teacher.subject.student',
            'routeParams' => ['assignment' => $assignment->id, 'studentId' => $student->id],
            'backUrl' => route('teacher.subject.stats', ['assignment' => $assignment->id, 'semester' => $semester->id]),
            'backLabel' => 'Về thống kê môn',
        ]);
    }

    private function semestersOf(Request $request, SchoolClass $class)
    {
        return $this->semesters->forSchool($request->user()->school_id)
            ->where('academic_year_id', $class->academic_year_id)
            ->sortBy('number')
            ->values();
    }
}
