<?php

namespace App\Services\Subject;

use App\Enums\AnnouncementType;
use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Models\CommentResult;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Nhập, công bố và thu hồi kết quả Đạt/Chưa đạt của môn đánh giá bằng nhận xét. */
final class CommentOutcomeService
{
    public function __construct(private readonly AnnouncementService $announcements) {}

    /**
     * @param list<int> $studentIds học sinh của lớp
     * @param array<int|string, mixed> $items [student_id => pass|fail|'']; ô đã công bố không đổi
     * @param string $action save | publish | unpublish
     */
    public function apply(User $actor, TeachingAssignment $assignment, Semester $semester, array $studentIds, array $items, string $action): int
    {
        return DB::transaction(function () use ($actor, $assignment, $semester, $studentIds, $items, $action): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);
            Gate::forUser($actor)->authorize('view', $assignment);

            if ($semester->isLocked()) {
                throw ValidationException::withMessages(['outcome' => 'Học kỳ đã khóa điểm, không thể thay đổi.']);
            }

            $slot = ['subject_id' => $assignment->subject_id, 'semester_id' => $semester->id];
            $existing = CommentResult::query()->where($slot)->whereIn('student_id', $studentIds)->get()->keyBy('student_id');

            if ($action !== 'unpublish') {
                foreach ($studentIds as $id) {
                    $row = $existing->get($id);
                    if ($row?->status === ScoreStatus::Published || ! array_key_exists($id, $items)) {
                        continue;
                    }
                    $value = CommentOutcome::tryFrom((string) $items[$id]);
                    if ($value === null) {
                        $row?->delete();
                        continue;
                    }
                    CommentResult::query()->updateOrCreate($slot + ['student_id' => $id], [
                        'school_id' => $assignment->schoolClass->school_id,
                        'result' => $value,
                        'status' => ScoreStatus::Draft,
                        'entered_by' => $actor->id,
                    ]);
                }
            }

            [$from, $to] = $action === 'unpublish'
                ? [ScoreStatus::Published, ScoreStatus::Draft]
                : [ScoreStatus::Draft, ScoreStatus::Published];
            $query = CommentResult::query()->where($slot)->whereIn('student_id', $studentIds);

            if ($action === 'save') {
                return $query->count();
            }

            $changed = (clone $query)->where('status', $from->value)->pluck('student_id')->all();
            if ($changed === []) {
                return 0;
            }
            (clone $query)->whereIn('student_id', $changed)->update(['status' => $to->value]);
            $this->notify($actor, $assignment, $semester, $changed, $action === 'publish');

            return count($changed);
        });
    }

    /** @param list<int> $studentIds */
    private function notify(User $actor, TeachingAssignment $assignment, Semester $semester, array $studentIds, bool $published): void
    {
        $userIds = Student::query()->whereIn('id', $studentIds)->get(['user_id', 'parent_user_id'])
            ->flatMap(fn (Student $s) => [$s->user_id, $s->parent_user_id])->filter()->map(fn ($id) => (int) $id)->values()->all();

        if ($userIds === []) {
            return;
        }

        $class = $assignment->schoolClass;
        $this->announcements->createForUsers(
            $class->school_id,
            $actor->id,
            AnnouncementType::GradesPublished,
            ($published ? 'Đã công bố kết quả môn ' : 'Đã thu hồi kết quả môn ').$assignment->subject->name,
            "Lớp {$class->name}, học kỳ {$semester->number}.",
            $class->id,
            $userIds,
        );
    }
}
