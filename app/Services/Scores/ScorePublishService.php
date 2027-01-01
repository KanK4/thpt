<?php

namespace App\Services\Scores;

use App\Enums\AnnouncementType;
use App\Enums\ScoreAuditAction;
use App\Enums\ScoreStatus;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\ScoreAuditLog;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT chuyển điểm giữa nháp và đã công bố. Kiểm quyền bằng ScorePolicy (publish, unpublish),
 * rồi ghi score_audit_logs (published, unpublished) trong cùng một transaction.
 *
 * Công bố đi theo lô (một phân công trong một học kỳ); thu hồi đi từng ô điểm và bắt buộc có lý do.
 * Cả hai khóa dòng học kỳ trước, để không đua với việc khóa học kỳ cùng lúc (thứ tự khóa: học kỳ rồi điểm).
 */
final class ScorePublishService
{
    public const REASON_MIN = 5;

    public const REASON_MAX = 255;

    private const BATCH_SIZE = 500;

    public function __construct(
        private readonly ?AnnouncementService $announcements = null,
    ) {}

    /**
     * Công bố mọi điểm nháp của một phân công (lớp + môn) trong một học kỳ.
     * Ném AuthorizationException nếu không có quyền.
     *
     * @return int số ô điểm đã được công bố (0 nếu không có điểm nháp nào)
     */
    public function publishBatch(User $actor, TeachingAssignment $assignment, Semester $semester): int
    {
        return DB::transaction(function () use ($actor, $assignment, $semester): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('publish', [Score::class, $assignment, $semester]);

            $drafts = Score::query()
                ->where('subject_id', $assignment->subject_id)
                ->where('semester_id', $semester->id)
                ->where('status', ScoreStatus::Draft->value)
                ->whereIn(
                    'student_id',
                    ClassStudent::query()
                        ->select('student_id')
                        ->where('class_id', $assignment->class_id)
                        ->where('academic_year_id', $semester->academic_year_id)
                        ->whereNull('left_at'),
                )
                ->lockForUpdate()
                ->get(['id', 'student_id', 'subject_id', 'semester_id', 'value']);

            if ($drafts->isEmpty()) {
                return 0;
            }

            $now = now();

            foreach ($drafts->chunk(self::BATCH_SIZE) as $chunk) {
                Score::query()
                    ->whereIn('id', $chunk->pluck('id')->all())
                    ->update(['status' => ScoreStatus::Published->value, 'published_at' => $now]);

                ScoreAuditLog::query()->insert(
                    $chunk
                        ->map(fn (Score $score): array => $this->auditRow(
                            $actor,
                            $score,
                            ScoreAuditAction::Published,
                            ScoreStatus::Draft,
                            ScoreStatus::Published,
                            null,
                            $now,
                        ))
                        ->all(),
                );
            }

            $this->announceGrades($actor, $assignment, $semester, $drafts);

            return $drafts->count();
        });
    }

    /**
     * Thu hồi công bố một ô điểm: đã công bố thành nháp, kèm lý do bắt buộc.
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu lý do không hợp lệ.
     */
    public function unpublish(User $actor, Score $score, string $reason): Score
    {
        return DB::transaction(function () use ($actor, $score, $reason): Score {
            $semester = Semester::query()->lockForUpdate()->findOrFail($score->semester_id);

            // Đọc lại điểm sau khi khóa để lấy trạng thái mới nhất (tránh thu hồi hai lần).
            $score = Score::query()->lockForUpdate()->findOrFail($score->id);
            $score->setRelation('semester', $semester);

            Gate::forUser($actor)->authorize('unpublish', $score);

            $reason = self::cleanReason($reason);

            $score->update(['status' => ScoreStatus::Draft, 'published_at' => null]);

            ScoreAuditLog::query()->insert([
                $this->auditRow(
                    $actor,
                    $score,
                    ScoreAuditAction::Unpublished,
                    ScoreStatus::Published,
                    ScoreStatus::Draft,
                    $reason,
                    now(),
                ),
            ]);

            $this->announceUnpublish($actor, $score, $semester);

            return $score;
        });
    }

    /** Báo cho riêng học sinh và phụ huynh của em đó (không kèm điểm, không kèm lý do nội bộ). */
    private function announceUnpublish(User $actor, Score $score, Semester $semester): void
    {
        $score->loadMissing(['student', 'subject']);
        $student = $score->student;
        $subject = $score->subject->name;

        ($this->announcements ?? new AnnouncementService())->createForUsers(
            $student->school_id,
            $actor->id,
            AnnouncementType::GradesPublished,
            "Thu hồi điểm: {$subject}",
            "Giáo viên đã thu hồi một điểm môn {$subject} học kỳ {$semester->number} để kiểm tra lại. Điểm sẽ hiện lại khi được công bố.",
            null,
            array_values(array_filter([$student->user_id, $student->parent_user_id])),
            $student->id,
        );
    }

    /** Cắt khoảng trắng và kiểm độ dài lý do (dùng chung cho thu hồi công bố và mở khóa học kỳ). */
    public static function cleanReason(string $reason): string
    {
        $reason = trim($reason);
        $length = mb_strlen($reason);

        if ($length < self::REASON_MIN || $length > self::REASON_MAX) {
            throw ValidationException::withMessages([
                'reason' => sprintf('Lý do phải từ %d đến %d ký tự.', self::REASON_MIN, self::REASON_MAX),
            ]);
        }

        return $reason;
    }

    /**
     * Một thông báo "điểm mới" cho cả lớp (không kèm số điểm), gửi tới tài khoản học sinh và phụ huynh
     * của những học sinh có điểm vừa được công bố. Chạy trong transaction của publishBatch.
     *
     * @param Collection<int, Score> $drafts các điểm vừa công bố
     */
    private function announceGrades(User $actor, TeachingAssignment $assignment, Semester $semester, Collection $drafts): void
    {
        $assignment->loadMissing(['schoolClass', 'subject']);
        $subject = $assignment->subject->name;

        $userIds = [];

        foreach (Student::query()->whereIn('id', $drafts->pluck('student_id')->unique()->all())->get(['id', 'user_id', 'parent_user_id']) as $student) {
            foreach ([$student->user_id, $student->parent_user_id] as $userId) {
                if ($userId !== null) {
                    $userIds[] = (int) $userId;
                }
            }
        }

        ($this->announcements ?? new AnnouncementService())->createForUsers(
            $assignment->school_id,
            $actor->id,
            AnnouncementType::GradesPublished,
            "Điểm mới: {$subject}",
            "Lớp {$assignment->schoolClass->name} có điểm mới môn {$subject} học kỳ {$semester->number}.",
            $assignment->class_id,
            $userIds,
        );
    }

    /**
     * Giá trị điểm không đổi khi công bố hay thu hồi, nên old_value và new_value cùng là giá trị hiện tại
     * (để dòng nhật ký tự đủ nghĩa: điểm nào đã được công bố hay thu hồi).
     *
     * @return array<string, mixed>
     */
    private function auditRow(
        User $actor,
        Score $score,
        ScoreAuditAction $action,
        ScoreStatus $from,
        ScoreStatus $to,
        ?string $reason,
        CarbonInterface $now,
    ): array {
        return [
            'score_id' => $score->id,
            'student_id' => $score->student_id,
            'subject_id' => $score->subject_id,
            'semester_id' => $score->semester_id,
            'action' => $action->value,
            'old_value' => $score->value,
            'new_value' => $score->value,
            'old_status' => $from->value,
            'new_status' => $to->value,
            'changed_by' => $actor->id,
            'reason' => $reason,
            'created_at' => $now,
        ];
    }
}