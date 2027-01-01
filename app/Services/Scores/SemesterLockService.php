<?php

namespace App\Services\Scores;

use App\Enums\ActivityAction;
use App\Enums\ScoreStatus;
use App\Models\ActivityLog;
use App\Models\Score;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT khóa và mở khóa điểm của một học kỳ (semesters.grades_locked_at).
 * Kiểm quyền bằng SemesterPolicy (chỉ quản trị trường), ghi activity_logs trong cùng một transaction:
 * ai khóa, ai mở, mở khóa vì lý do gì (lịch sử giữ đủ qua nhiều lần khóa và mở).
 *
 * Học kỳ đã khóa thì không ai nhập, sửa, xóa, công bố hay thu hồi điểm (kể cả admin);
 * muốn sửa phải mở khóa trước, và mở khóa bắt buộc có lý do.
 * Khóa dòng học kỳ trước khi đổi để không đua với ScorePublishService (thứ tự khóa: học kỳ rồi điểm).
 */
final class SemesterLockService
{
    private const SUBJECT_TYPE = 'semester';

    /**
     * Khóa điểm học kỳ. Không tự công bố điểm nháp còn lại.
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu học kỳ đã khóa.
     *
     * @return int số ô điểm còn là nháp tại thời điểm khóa (để quản trị biết còn điểm chưa công bố)
     */
    public function lock(User $actor, Semester $semester): int
    {
        return DB::transaction(function () use ($actor, $semester): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('lock', $semester);

            if ($semester->isLocked()) {
                throw ValidationException::withMessages(['semester' => 'Học kỳ này đã khóa điểm.']);
            }

            $semester->forceFill(['grades_locked_at' => now()])->save();

            $drafts = Score::query()
                ->where('semester_id', $semester->id)
                ->where('status', ScoreStatus::Draft->value)
                ->whereHas('student', fn ($s) => $s->where('status', \App\Enums\StudentStatus::Active->value))
                ->count();

            $this->log($actor, $semester, ActivityAction::SemesterLocked, ['drafts_remaining' => $drafts]);

            return $drafts;
        });
    }

    /**
     * Mở khóa điểm học kỳ, bắt buộc có lý do (5 đến 255 ký tự).
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu học kỳ chưa khóa hoặc lý do sai.
     */
    public function unlock(User $actor, Semester $semester, string $reason): Semester
    {
        return DB::transaction(function () use ($actor, $semester, $reason): Semester {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('unlock', $semester);

            if (! $semester->isLocked()) {
                throw ValidationException::withMessages(['semester' => 'Học kỳ này chưa khóa điểm.']);
            }

            $reason = ScorePublishService::cleanReason($reason);
            $lockedAt = $semester->grades_locked_at;

            $semester->forceFill(['grades_locked_at' => null])->save();

            $this->log($actor, $semester, ActivityAction::SemesterUnlocked, [
                'reason' => $reason,
                'was_locked_at' => $lockedAt->toIso8601String(),
            ]);

            return $semester;
        });
    }

    /** @param array<string, mixed> $details */
    private function log(User $actor, Semester $semester, ActivityAction $action, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $semester->school_id,
            'user_id' => $actor->id,
            'action' => $action->value,
            'subject_type' => self::SUBJECT_TYPE,
            'subject_id' => $semester->id,
            'details' => ['number' => $semester->number] + $details,
        ]);
    }
}
