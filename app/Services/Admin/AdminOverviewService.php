<?php

namespace App\Services\Admin;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Enums\ScoreStatus;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Score;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiSettings;

/**
 * Số liệu cho trang Tổng quan của quản trị trường (chỉ đọc, chỉ trong trường của người đăng nhập).
 */
final class AdminOverviewService
{
    public function __construct(private readonly AiSettings $ai) {}

    /** @return array<string, mixed> */
    public function build(int $schoolId): array
    {
        $students = Student::query()->where('school_id', $schoolId)->count();
        $missingParents = Student::query()->where('school_id', $schoolId)->whereNull('parent_user_id')->count();
        $teachers = Teacher::query()->where('school_id', $schoolId)->count();

        $year = AcademicYear::query()->where('school_id', $schoolId)->where('is_current', true)->first();
        $classes = $year === null
            ? 0
            : SchoolClass::query()->where('school_id', $schoolId)->where('academic_year_id', $year->id)->count();

        $pausedAccounts = User::query()
            ->where('school_id', $schoolId)
            ->whereIn('role', [Role::Teacher->value, Role::Guardian->value, Role::Student->value])
            ->where('is_active', false)
            ->count();

        $draftScores = Score::query()->where('school_id', $schoolId)->where('status', ScoreStatus::Draft->value)->count();

        $semesters = Semester::query()->where('school_id', $schoolId)->get();
        $openSemesters = $semesters->filter(fn (Semester $s): bool => ! $s->isLocked())->count();

        $recent = ActivityLog::query()
            ->where('school_id', $schoolId)
            ->with('user:id,full_name')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(function (ActivityLog $log): array {
                $action = ActivityAction::tryFrom((string) $log->action);

                return [
                    'label' => $action?->label() ?? (string) $log->action,
                    'who' => $log->user?->full_name ?? 'Hệ thống',
                    'at' => $log->created_at,
                ];
            })
            ->all();

        return [
            'students' => $students,
            'teachers' => $teachers,
            'parents' => $students - $missingParents,
            'classes' => $classes,
            'yearName' => $year?->name,
            'missingParents' => $missingParents,
            'pausedAccounts' => $pausedAccounts,
            'draftScores' => $draftScores,
            'semesterTotal' => $semesters->count(),
            'semesterOpen' => $openSemesters,
            'aiEnabled' => $this->ai->isEnabled($schoolId),
            'recent' => $recent,
        ];
    }
}
