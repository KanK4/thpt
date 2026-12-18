<?php

namespace App\Services\Homeroom;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * GVCN gửi thông báo cho cả lớp chủ nhiệm (học sinh và/hoặc phụ huynh). Không có bảng mới:
 * tạo qua AnnouncementService::createForUsers. Tự kiểm quyền bằng SchoolClassPolicy::manageHomeroom.
 * Người nhận chỉ gồm học sinh đang học lớp này (không gồm em đã rời lớp).
 */
final class HomeroomAnnouncementService
{
    public const ALL = 'all';

    public const STUDENTS = 'students';

    public const GUARDIANS = 'guardians';

    public const AUDIENCES = [self::ALL, self::STUDENTS, self::GUARDIANS];

    public function __construct(
        private readonly ?HomeroomClassService $homeroom = null,
        private readonly ?AnnouncementService $announcements = null,
    ) {}

    /**
     * Số tài khoản nhận được theo từng nhóm đối tượng (để hiện cạnh lựa chọn).
     *
     * @return array{all: int, students: int, guardians: int}
     */
    public function audienceCounts(SchoolClass $class): array
    {
        $students = $this->userIds($class, self::STUDENTS);
        $guardians = $this->userIds($class, self::GUARDIANS);

        return [
            self::ALL => count(array_unique(array_merge($students, $guardians))),
            self::STUDENTS => count($students),
            self::GUARDIANS => count($guardians),
        ];
    }

    /**
     * Gửi thông báo. Ném AuthorizationException nếu $sender không chủ nhiệm lớp này.
     *
     * @return int số tài khoản đã nhận; 0 nếu lớp không có người nhận nào (không tạo gì)
     */
    public function send(SchoolClass $class, User $sender, string $title, string $body, string $audience): int
    {
        Gate::forUser($sender)->authorize('manageHomeroom', $class);

        $ids = $this->userIds($class, $audience);
        $text = $body."\n\n— Giáo viên chủ nhiệm {$sender->full_name}, lớp {$class->name}";

        $announcement = ($this->announcements ?? new AnnouncementService())->createForUsers(
            $class->school_id,
            $sender->id,
            AnnouncementType::General,
            $title,
            $text,
            $class->id,
            $ids,
        );

        return $announcement === null ? 0 : count($ids);
    }

    /**
     * Các thông báo người này đã gửi cho lớp, mới nhất trước, kèm recipients_count và read_count.
     *
     * @return Collection<int, Announcement>
     */
    public function sent(SchoolClass $class, User $sender, int $limit = 10): Collection
    {
        return Announcement::query()
            ->where('school_id', $class->school_id)
            ->where('created_by', $sender->id)
            ->where('class_id', $class->id)
            ->where('type', AnnouncementType::General->value)
            ->withCount([
                'recipients',
                'recipients as read_count' => fn ($query) => $query->whereNotNull('read_at'),
            ])
            ->orderByDesc('id')
            ->limit($limit)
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
