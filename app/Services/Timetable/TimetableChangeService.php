<?php

namespace App\Services\Timetable;

use App\Enums\AnnouncementType;
use App\Models\Announcement;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use App\Services\Announcements\ClassRecipients;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Thay đổi theo ngày (nghỉ, dạy thay, đổi phòng): báo tin, hủy khi lịch gốc đổi, kiểm trùng với lịch gốc. */
final class TimetableChangeService
{
    /**
     * Thay đổi từ hôm nay trở đi của các tiết, kèm tiết gốc.
     *
     * @param list<int> $entryIds
     * @return Collection<int, TimetableChange>
     */
    public function upcoming(array $entryIds): Collection
    {
        return TimetableChange::query()->whereIn('timetable_entry_id', $entryIds)
            ->whereDate('change_date', '>=', today())->with('entry')->orderBy('change_date')->get();
    }

    /**
     * Hủy các thay đổi vì lịch gốc đổi, và báo cho người liên quan. Gọi TRƯỚC khi xóa tiết gốc.
     *
     * @param Collection<int, TimetableChange> $changes
     */
    public function cancel(User $actor, Collection $changes): void
    {
        foreach ($changes as $change) {
            $this->notify($actor, $change->entry, $change->change_date, 'đã hủy thay đổi đã báo trước đó vì thời khóa biểu vừa được xếp lại', $change->new_teacher_id);
            TimetableChange::query()->whereKey($change->id)->delete();
        }
    }

    /**
     * Giáo viên đã nhận dạy thay, hoặc phòng đã được đổi tới, ở đúng tiết này vào một ngày sắp tới (của lớp khác).
     *
     * @param list<int> $exceptClassIds
     */
    public function clash(int $semesterId, int $day, int $periodId, ?int $teacherId, ?int $roomId, array $exceptClassIds): ?TimetableChange
    {
        return TimetableChange::query()
            ->whereDate('change_date', '>=', today())
            ->whereHas('entry', fn ($q) => $q->where('semester_id', $semesterId)->where('day_of_week', $day)
                ->where('period_id', $periodId)->whereNotIn('class_id', $exceptClassIds))
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('type', 'substitute')->where('new_teacher_id', $teacherId ?? 0))
                ->orWhere(fn ($w) => $w->where('type', 'room_changed')->where('new_room_id', $roomId ?? 0)))
            ->with('entry.schoolClass')->orderBy('change_date')->first();
    }

    public function clashMessage(TimetableChange $change): string
    {
        $what = $change->type->value === 'substitute' ? 'Giáo viên này đã nhận dạy thay' : 'Phòng này đã được đổi tới cho';

        return $what.' lớp '.$change->entry->schoolClass?->name.' ngày '.$change->change_date->format('d/m/Y')
            .' ở đúng tiết đó. Hãy hủy thay đổi đó trước.';
    }

    /**
     * Thời khóa biểu tuần của học kỳ đang diễn ra bị xếp lại: báo gia đình.
     * Xếp từng tiết liên tục nên mỗi lớp chỉ giữ một thông báo mỗi ngày (thay bằng bản mới).
     *
     * @param list<int> $classIds
     */
    public function notifyWeekly(User $actor, Semester $semester, array $classIds): void
    {
        if ($semester->start_date->gt(today()) || $semester->end_date->lt(today())) {
            return;
        }

        foreach (SchoolClass::query()->whereIn('id', $classIds)->get() as $class) {
            $title = "Thời khóa biểu lớp {$class->name} vừa thay đổi";
            Announcement::query()->where('class_id', $class->id)->where('title', $title)
                ->whereDate('created_at', today())->delete();
            app(AnnouncementService::class)->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::Timetable,
                $title,
                'Nhà trường vừa xếp lại thời khóa biểu tuần. Mời xem lịch mới.',
                $class->id,
                ClassRecipients::ids($class->id),
            );
        }
    }

    /** Báo học sinh, phụ huynh của lớp, giáo viên của tiết và giáo viên dạy thay. */
    public function notify(User $actor, TimetableEntry $entry, CarbonInterface $date, string $what, ?int $substitute): void
    {
        $teachers = Teacher::query()->whereIn('id', array_filter([$entry->teacher_id, $substitute]))
            ->whereNotNull('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
        $class = SchoolClass::query()->findOrFail($entry->class_id);
        $period = Period::query()->find($entry->period_id);

        app(AnnouncementService::class)->createForUsers(
            $actor->school_id,
            $actor->id,
            AnnouncementType::Timetable,
            'Đổi lịch học ngày '.$date->format('d/m'),
            "Lớp {$class->name}, tiết {$period?->number} ngày {$date->format('d/m/Y')}: {$what}.",
            $class->id,
            array_values(array_unique([...ClassRecipients::ids($class->id), ...$teachers])),
        );
    }
}
