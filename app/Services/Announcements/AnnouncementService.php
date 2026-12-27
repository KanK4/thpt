<?php

namespace App\Services\Announcements;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * NƠI DUY NHẤT tạo thông báo và đọc hộp thư thông báo của một người dùng.
 * Không kiểm quyền xem trang: route chỉ cần đăng nhập, mỗi người chỉ thấy dòng người nhận của chính mình.
 * Người sinh thông báo (ví dụ ScorePublishService) tự kiểm quyền hành động của mình rồi gọi createForUsers.
 */
final class AnnouncementService
{
    private const INSERT_CHUNK = 500;

    /**
     * Tạo một thông báo và các dòng người nhận (bỏ trùng) trong một transaction.
     *
     * @param list<int> $userIds
     * @return Announcement|null null nếu không có người nhận nào (không tạo gì)
     */
    public function createForUsers(
        int $schoolId,
        ?int $createdBy,
        AnnouncementType $type,
        string $title,
        ?string $body,
        ?int $classId,
        array $userIds,
        ?int $studentId = null,
    ): ?Announcement {
        $userIds = array_values(array_unique($userIds));

        if ($userIds === []) {
            return null;
        }

        return DB::transaction(function () use ($schoolId, $createdBy, $type, $title, $body, $classId, $userIds, $studentId): Announcement {
            $announcement = Announcement::create([
                'school_id' => $schoolId,
                'created_by' => $createdBy,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'class_id' => $classId,
                'student_id' => $studentId,
            ]);

            $now = now();

            foreach (array_chunk($userIds, self::INSERT_CHUNK) as $chunk) {
                AnnouncementRecipient::query()->insert(array_map(
                    fn (int $userId): array => [
                        'announcement_id' => $announcement->id,
                        'user_id' => $userId,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $chunk,
                ));
            }

            return $announcement;
        });
    }

    /** Số thông báo chưa đọc của người dùng (cho huy hiệu chuông). */
    public function unreadCount(User $user): int
    {
        return AnnouncementRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /** @return list<AnnouncementItem> mới nhất trước */
    public function list(User $user, int $limit = 20): array
    {
        return AnnouncementRecipient::query()
            ->where('user_id', $user->id)
            ->with('announcement')
            ->orderByDesc('announcement_id')
            ->limit($limit)
            ->get()
            ->map(fn (AnnouncementRecipient $recipient): AnnouncementItem => new AnnouncementItem(
                (int) $recipient->announcement_id,
                $recipient->announcement->type,
                $recipient->announcement->title,
                $recipient->announcement->body,
                $recipient->announcement->created_at,
                $recipient->read_at,
                $recipient->announcement->class_id,
                $recipient->announcement->student_id,
            ))
            ->all();
    }

    /**
     * Đánh dấu đã đọc. Chỉ người nhận được làm; đọc lần hai giữ nguyên thời điểm đọc đầu tiên.
     * Ném AuthorizationException nếu thông báo không dành cho người dùng này.
     */
    public function markRead(User $user, Announcement $announcement): void
    {
        $recipient = AnnouncementRecipient::query()
            ->where('announcement_id', $announcement->id)
            ->where('user_id', $user->id)
            ->first();

        if ($recipient === null) {
            throw new AuthorizationException('Thông báo này không dành cho bạn.');
        }

        if ($recipient->read_at === null) {
            $recipient->update(['read_at' => now()]);
        }
    }

        /** Đánh dấu đã đọc mọi thông báo chưa đọc của chính người dùng. Trả về số dòng đã đổi. */
    public function markAllRead(User $user): int
    {
        return AnnouncementRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}