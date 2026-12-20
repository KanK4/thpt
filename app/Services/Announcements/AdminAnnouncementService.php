<?php

namespace App\Services\Announcements;

use App\Enums\ActivityAction;
use App\Enums\AnnouncementType;
use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Homeroom\HomeroomClassService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Quản trị trường gửi thông báo: cả trường, riêng giáo viên / học sinh / phụ huynh, hoặc theo lớp.
 * Chỉ gửi tới tài khoản đang hoạt động trong đúng trường. Tạo qua AnnouncementService::createForUsers,
 * ghi activity_logs (kèm mã thông báo) để xem lại lịch sử đã gửi.
 */
final class AdminAnnouncementService
{
    public const ALL = 'all';

    public const TEACHERS = 'teachers';

    public const STUDENTS = 'students';

    public const PARENTS = 'parents';

    public const CLASS_ALL = 'class_all';

    public const CLASS_STUDENTS = 'class_students';

    public const CLASS_PARENTS = 'class_parents';

    public const CLASS_TEACHERS = 'class_teachers';

    public const SCHOOL_AUDIENCES = [self::ALL, self::TEACHERS, self::STUDENTS, self::PARENTS];

    public const CLASS_AUDIENCES = [self::CLASS_ALL, self::CLASS_STUDENTS, self::CLASS_PARENTS, self::CLASS_TEACHERS];

    public function __construct(
        private readonly ?AnnouncementService $announcements = null,
        private readonly ?HomeroomClassService $homeroom = null,
    ) {}

    /** @return list<string> */
    public static function audiences(): array
    {
        return array_merge(self::SCHOOL_AUDIENCES, self::CLASS_AUDIENCES);
    }

    /** Lớp của năm học hiện tại, sắp theo khối rồi tên. */
    public function classes(int $schoolId): \Illuminate\Support\Collection
    {
        $year = AcademicYear::query()->where('school_id', $schoolId)->where('is_current', true)->first();

        if ($year === null) {
            return collect();
        }

        return SchoolClass::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $year->id)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    /**
     * Số người nhận cho mỗi nhóm, để hiện ngay cạnh lựa chọn trước khi gửi.
     *
     * @return array{school: array<string,int>, classes: array<int, array<string,int>>}
     */
    public function counts(int $schoolId): array
    {
        $school = [];
        foreach (self::SCHOOL_AUDIENCES as $audience) {
            $school[$audience] = count($this->schoolUserIds($schoolId, $audience));
        }

        $classes = [];
        foreach ($this->classes($schoolId) as $class) {
            foreach (self::CLASS_AUDIENCES as $audience) {
                $classes[$class->id][$audience] = count($this->classUserIds($class, $audience));
            }
        }

        return ['school' => $school, 'classes' => $classes];
    }

    /**
     * Gửi thông báo. Ném AuthorizationException nếu $sender không phải quản trị của trường.
     *
     * @return int số tài khoản đã nhận; 0 nếu nhóm đã chọn không có ai (không tạo gì)
     */
    public function send(User $sender, School $school, string $audience, ?int $classId, string $title, string $body): int
    {
        Gate::forUser($sender)->authorize('sendAnnouncements', $school);

        if (! in_array($audience, self::audiences(), true)) {
            throw new InvalidArgumentException('Nhóm nhận thông báo không hợp lệ.');
        }

        $class = null;
        if (in_array($audience, self::CLASS_AUDIENCES, true)) {
            $class = SchoolClass::query()->where('school_id', $school->id)->find($classId);
            if ($class === null) {
                throw new InvalidArgumentException('Lớp không tồn tại trong trường này.');
            }
            $ids = $this->classUserIds($class, $audience);
        } else {
            $ids = $this->schoolUserIds($school->id, $audience);
        }

        return DB::transaction(function () use ($sender, $school, $audience, $class, $title, $body, $ids): int {
            $announcement = ($this->announcements ?? new AnnouncementService())->createForUsers(
                $school->id,
                $sender->id,
                AnnouncementType::General,
                $title,
                $body,
                $class?->id,
                $ids,
            );

            if ($announcement === null) {
                return 0;
            }

            ActivityLog::query()->create([
                'school_id' => $school->id,
                'user_id' => $sender->id,
                'action' => ActivityAction::AnnouncementSent->value,
                'subject_type' => 'announcement',
                'subject_id' => $announcement->id,
                'details' => [
                    'announcement_id' => $announcement->id,
                    'audience' => $audience,
                    'class_id' => $class?->id,
                    'recipients' => count($ids),
                ],
            ]);

            return count($ids);
        });
    }

    /**
     * Các thông báo quản trị đã gửi, mới nhất trước, kèm recipients_count, read_count và nhóm nhận.
     *
     * @return list<array{announcement: Announcement, audience: string}>
     */
    public function sent(int $schoolId, int $limit = 15): array
    {
        $logs = ActivityLog::query()
            ->where('school_id', $schoolId)
            ->where('action', ActivityAction::AnnouncementSent->value)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $byId = Announcement::query()
            ->whereIn('id', $logs->map(fn (ActivityLog $l): int => (int) ($l->details['announcement_id'] ?? 0))->filter()->all())
            ->with('schoolClass:id,name')
            ->withCount([
                'recipients',
                'recipients as read_count' => fn ($q) => $q->whereNotNull('read_at'),
            ])
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($logs as $log) {
            $announcement = $byId->get((int) ($log->details['announcement_id'] ?? 0));
            if ($announcement !== null) {
                $rows[] = ['announcement' => $announcement, 'audience' => (string) ($log->details['audience'] ?? '')];
            }
        }

        return $rows;
    }

    public static function audienceLabel(string $audience): string
    {
        return match ($audience) {
            self::ALL => 'Cả trường',
            self::TEACHERS => 'Toàn bộ giáo viên',
            self::STUDENTS => 'Toàn bộ học sinh',
            self::PARENTS => 'Toàn bộ phụ huynh',
            self::CLASS_ALL => 'Cả lớp (học sinh, phụ huynh, giáo viên)',
            self::CLASS_STUDENTS => 'Học sinh của lớp',
            self::CLASS_PARENTS => 'Phụ huynh của lớp',
            self::CLASS_TEACHERS => 'Giáo viên của lớp',
            default => $audience,
        };
    }

    /** @return list<int> */
    private function schoolUserIds(int $schoolId, string $audience): array
    {
        $ids = [];

        if (in_array($audience, [self::ALL, self::TEACHERS], true)) {
            $ids = array_merge($ids, Teacher::query()->where('school_id', $schoolId)->whereNotNull('user_id')->pluck('user_id')->all());
        }

        if (in_array($audience, [self::ALL, self::STUDENTS, self::PARENTS], true)) {
            $students = Student::query()->where('school_id', $schoolId)->where('status', StudentStatus::Active->value)->get(['user_id', 'parent_user_id']);
            foreach ($students as $student) {
                if ($audience !== self::PARENTS && $student->user_id !== null) {
                    $ids[] = (int) $student->user_id;
                }
                if ($audience !== self::STUDENTS && $student->parent_user_id !== null) {
                    $ids[] = (int) $student->parent_user_id;
                }
            }
        }

        return $this->onlyActive($schoolId, $ids);
    }

    /** @return list<int> */
    private function classUserIds(SchoolClass $class, string $audience): array
    {
        $ids = [];

        if (in_array($audience, [self::CLASS_ALL, self::CLASS_STUDENTS, self::CLASS_PARENTS], true)) {
            foreach (($this->homeroom ?? new HomeroomClassService())->studentsOf($class) as $student) {
                if ($audience !== self::CLASS_PARENTS && $student->user_id !== null) {
                    $ids[] = (int) $student->user_id;
                }
                if ($audience !== self::CLASS_STUDENTS && $student->parent_user_id !== null) {
                    $ids[] = (int) $student->parent_user_id;
                }
            }
        }

        if (in_array($audience, [self::CLASS_ALL, self::CLASS_TEACHERS], true)) {
            $teacherIds = TeachingAssignment::query()->where('class_id', $class->id)->pluck('teacher_id')->all();
            if ($class->homeroom_teacher_id !== null) {
                $teacherIds[] = $class->homeroom_teacher_id;
            }
            $ids = array_merge($ids, Teacher::query()->whereIn('id', array_unique($teacherIds))->whereNotNull('user_id')->pluck('user_id')->all());
        }

        return $this->onlyActive((int) $class->school_id, $ids);
    }

    /**
     * Giữ lại tài khoản đang hoạt động, cùng trường, đúng vai trò của người nhận.
     *
     * @param list<int|string> $ids
     * @return list<int>
     */
    private function onlyActive(int $schoolId, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $kept = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $kept = array_merge($kept, User::query()
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->whereIn('role', [Role::Teacher->value, Role::Student->value, Role::Guardian->value])
                ->whereIn('id', $chunk)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all());
        }

        return $kept;
    }
}
