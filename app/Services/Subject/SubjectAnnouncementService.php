<?php

namespace App\Services\Subject;

use App\Enums\AnnouncementType;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use App\Services\Homeroom\HomeroomClassService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Giáo viên bộ môn gửi thông báo cho học sinh và/hoặc phụ huynh của lớp mình dạy (một phân công = lớp + môn).
 * Không có bảng mới: tạo qua AnnouncementService::createForUsers, ghi activity_logs (subject_type
 * "teaching_assignment") để biết thông báo nào thuộc phân công nào. Tự kiểm quyền bằng TeachingAssignmentPolicy::view.
 * Người nhận chỉ gồm học sinh đang học lớp này (không gồm em đã rời lớp).
 */
final class SubjectAnnouncementService
{
    public const ALL = 'all';

    public const STUDENTS = 'students';

    public const GUARDIANS = 'guardians';

    public const AUDIENCES = [self::ALL, self::STUDENTS, self::GUARDIANS];

    public const LOG_ACTION = 'subject_announcement_sent';

    public const LOG_SUBJECT_TYPE = 'teaching_assignment';

    public function __construct(
        private readonly ?HomeroomClassService $homeroom = null,
        private readonly ?AnnouncementService $announcements = null,
    ) {}

    /**
     * Số tài khoản nhận được theo từng nhóm đối tượng (để hiện cạnh lựa chọn trước khi gửi).
     *
     * @return array{all: int, students: int, guardians: int}
     */
    public function audienceCounts(TeachingAssignment $assignment): array
    {
        $class = $assignment->schoolClass;
        $students = $this->userIds($class, self::STUDENTS);
        $guardians = $this->userIds($class, self::GUARDIANS);

        return [
            self::ALL => count(array_unique(array_merge($students, $guardians))),
            self::STUDENTS => count($students),
            self::GUARDIANS => count($guardians),
        ];
    }

    /**
     * Gửi thông báo. Ném AuthorizationException nếu $sender không phải giáo viên của phân công này.
     *
     * @return int số tài khoản đã nhận; 0 nếu nhóm đã chọn không có tài khoản nào (không tạo gì)
     */
    public function send(TeachingAssignment $assignment, User $sender, string $title, string $body, string $audience): int
    {
        Gate::forUser($sender)->authorize('view', $assignment);

        $assignment->loadMissing(['schoolClass', 'subject']);
        $class = $assignment->schoolClass;
        $subject = $assignment->subject;

        $ids = $this->userIds($class, $audience);
        $text = $body."\n\n— Giáo viên {$sender->full_name}, môn {$subject->name}, lớp {$class->name}";

        return DB::transaction(function () use ($assignment, $sender, $class, $title, $text, $audience, $ids): int {
            $announcement = ($this->announcements ?? new AnnouncementService())->createForUsers(
                $class->school_id,
                $sender->id,
                AnnouncementType::General,
                $title,
                $text,
                $class->id,
                $ids,
            );

            if ($announcement === null) {
                return 0;
            }

            ActivityLog::query()->create([
                'school_id' => $class->school_id,
                'user_id' => $sender->id,
                'action' => self::LOG_ACTION,
                'subject_type' => self::LOG_SUBJECT_TYPE,
                'subject_id' => $assignment->id,
                'details' => [
                    'announcement_id' => $announcement->id,
                    'subject_id' => $assignment->subject_id,
                    'class_id' => $class->id,
                    'audience' => $audience,
                    'recipients' => count($ids),
                ],
            ]);

            return count($ids);
        });
    }

    /**
     * Các thông báo người này đã gửi cho đúng phân công này, mới nhất trước, kèm recipients_count và read_count.
     *
     * @return Collection<int, Announcement>
     */
    public function sent(TeachingAssignment $assignment, User $sender, int $limit = 10): Collection
    {
        $ids = ActivityLog::query()
            ->where('action', self::LOG_ACTION)
            ->where('subject_type', self::LOG_SUBJECT_TYPE)
            ->where('subject_id', $assignment->id)
            ->where('user_id', $sender->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ActivityLog $log): int => (int) ($log->details['announcement_id'] ?? 0))
            ->filter()
            ->values()
            ->all();

        if ($ids === []) {
            return new Collection();
        }

        return Announcement::query()
            ->whereIn('id', $ids)
            ->withCount([
                'recipients',
                'recipients as read_count' => fn ($query) => $query->whereNotNull('read_at'),
            ])
            ->orderByDesc('id')
            ->get();
    }

    /** @return list<int> id tài khoản, bỏ trùng và bỏ học sinh chưa có tài khoản */
    private function userIds(SchoolClass $class, string $audience): array
    {
        if (! in_array($audience, self::AUDIENCES, true)) {
            throw new InvalidArgumentException('Đối tượng nhận thông báo không hợp lệ.');
        }

        $ids = [];

        foreach (($this->homeroom ?? new HomeroomClassService())->studentsOf($class) as $student) {
            if ($audience !== self::GUARDIANS && $student->user_id !== null) {
                $ids[] = (int) $student->user_id;
            }
            if ($audience !== self::STUDENTS && $student->parent_user_id !== null) {
                $ids[] = (int) $student->parent_user_id;
            }
        }

        return array_values(array_unique($ids));
    }
}
