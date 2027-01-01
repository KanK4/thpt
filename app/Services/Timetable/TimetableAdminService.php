<?php

namespace App\Services\Timetable;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Quản trị xếp thời khóa biểu lớp: đặt hoặc bỏ từng tiết, sao chép giữa hai học kỳ.
 * Quyền theo trường do SchoolPolicy::manageTimetable. Ba ràng buộc unique của timetable_entries chặn trùng
 * lớp, giáo viên, phòng; ở đây kiểm trước để báo lỗi dễ hiểu (trùng với lớp nào).
 */
final class TimetableAdminService
{
    /** Số ngày trong tuần theo CSDL: 1 = thứ Hai ... 7 = Chủ nhật. */
    public const DAYS = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ nhật'];

    /** @return Collection<int, Period> */
    public function periods(int $schoolId): Collection
    {
        return Period::query()->where('school_id', $schoolId)->orderBy('number')->get();
    }

    /** @return Collection<int, Room> */
    public function rooms(int $schoolId): Collection
    {
        return Room::query()->where('school_id', $schoolId)->orderBy('name')->get();
    }

    /** @return \Illuminate\Support\Collection<int, TeachingAssignment> phân công dạy của lớp, kèm môn và giáo viên */
    public function assignments(SchoolClass $class): \Illuminate\Support\Collection
    {
        return TeachingAssignment::query()
            ->where('class_id', $class->id)
            ->with(['subject:id,code,name', 'teacher:id,teacher_code,full_name'])
            ->get()
            ->sortBy(fn (TeachingAssignment $a): string => (string) $a->subject?->name)
            ->values();
    }

    /** @return \Illuminate\Support\Collection<string, TimetableEntry> khóa "ngày-mã tiết" */
    public function entries(Semester $semester, SchoolClass $class): \Illuminate\Support\Collection
    {
        return TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->where('class_id', $class->id)
            ->with(['subject:id,code,name', 'teacher:id,teacher_code,full_name', 'room:id,name'])
            ->get()
            ->keyBy(fn (TimetableEntry $e): string => $e->day_of_week.'-'.$e->period_id);
    }

    /**
     * Đặt môn, giáo viên (và phòng) vào một tiết của lớp; có sẵn thì thay.
     *
     * @throws TimetableConflictException khi giáo viên hoặc phòng đã bận ở tiết đó
     * @throws InvalidArgumentException khi dữ liệu không thuộc đúng trường, lớp, học kỳ
     */
    public function setSlot(User $actor, School $school, Semester $semester, SchoolClass $class, int $day, Period $period, TeachingAssignment $assignment, ?Room $room): TimetableEntry
    {
        Gate::forUser($actor)->authorize('manageTimetable', $school);
        $this->assertScope($school, $semester, $class);

        if (! isset(self::DAYS[$day])) {
            throw new InvalidArgumentException('Ngày trong tuần không hợp lệ.');
        }
        if ($period->school_id !== $school->id) {
            throw new InvalidArgumentException('Tiết học không thuộc trường này.');
        }
        if ($assignment->class_id !== $class->id) {
            throw new InvalidArgumentException('Phân công dạy không thuộc lớp này.');
        }
        if ($room !== null && $room->school_id !== $school->id) {
            throw new InvalidArgumentException('Phòng học không thuộc trường này.');
        }

        if ($assignment->teacher?->user?->is_active === false) {
            throw new TimetableConflictException('Giáo viên '.$assignment->teacher->full_name.' đang bị tạm khóa. Hãy phân công giáo viên khác trước.');
        }

        $this->assertFree($semester, $class, $day, $period, $assignment->teacher_id, $room?->id);

        $changes = app(TimetableChangeService::class);
        $clash = $changes->clash($semester->id, $day, $period->id, $assignment->teacher_id, $room?->id, [$class->id]);
        if ($clash !== null) {
            throw new TimetableConflictException($changes->clashMessage($clash));
        }

        try {
            $entry = DB::transaction(function () use ($actor, $changes, $school, $semester, $class, $day, $period, $assignment, $room): TimetableEntry {
                // Đổi môn hoặc giáo viên: thay đổi theo ngày đã báo cho tiết cũ không còn đúng.
                $old = TimetableEntry::query()->where('semester_id', $semester->id)->where('class_id', $class->id)
                    ->where('day_of_week', $day)->where('period_id', $period->id)->first();
                if ($old !== null && ($old->subject_id !== $assignment->subject_id || $old->teacher_id !== $assignment->teacher_id)) {
                    $changes->cancel($actor, $changes->upcoming([$old->id]));
                }

                return TimetableEntry::query()->updateOrCreate(
                    ['semester_id' => $semester->id, 'class_id' => $class->id, 'day_of_week' => $day, 'period_id' => $period->id],
                    ['school_id' => $school->id, 'subject_id' => $assignment->subject_id, 'teacher_id' => $assignment->teacher_id, 'room_id' => $room?->id],
                );
            });
        } catch (QueryException) {
            throw new TimetableConflictException('Tiết này vừa bị thay đổi ở nơi khác (trùng giáo viên hoặc phòng). Hãy tải lại trang rồi thử lại.');
        }

        if ($entry->wasRecentlyCreated || $entry->wasChanged(['subject_id', 'teacher_id', 'room_id'])) {
            $changes->notifyWeekly($actor, $semester, [$class->id]);
        }

        $this->log($actor, $school, ActivityAction::TimetableSlotSet, $entry->id, [
            'class_id' => $class->id, 'semester_id' => $semester->id, 'day' => $day, 'period_id' => $period->id,
            'subject_id' => $assignment->subject_id, 'teacher_id' => $assignment->teacher_id, 'room_id' => $room?->id,
        ]);

        return $entry;
    }

    /** Bỏ một tiết. Trả về true nếu có tiết để bỏ. */
    public function clearSlot(User $actor, School $school, Semester $semester, SchoolClass $class, int $day, Period $period): bool
    {
        Gate::forUser($actor)->authorize('manageTimetable', $school);
        $this->assertScope($school, $semester, $class);

        $entry = TimetableEntry::query()
            ->where('semester_id', $semester->id)->where('class_id', $class->id)
            ->where('day_of_week', $day)->where('period_id', $period->id)->first();

        if ($entry === null) {
            return false;
        }

        DB::transaction(function () use ($actor, $entry): void {
            $changes = app(TimetableChangeService::class);
            $changes->cancel($actor, $changes->upcoming([$entry->id]));
            $entry->delete();
        });
        app(TimetableChangeService::class)->notifyWeekly($actor, $semester, [$class->id]);
        $this->log($actor, $school, ActivityAction::TimetableSlotCleared, $entry->id, [
            'class_id' => $class->id, 'semester_id' => $semester->id, 'day' => $day, 'period_id' => $period->id,
        ]);

        return true;
    }

    /**
     * Sao chép thời khóa biểu từ học kỳ này sang học kỳ khác của cùng năm học. Chỉ chép những lớp
     * CHƯA có tiết nào ở học kỳ đích (không ghi đè). $only = null nghĩa là mọi lớp.
     *
     * @return int số tiết đã chép
     */
    public function copy(User $actor, School $school, Semester $from, Semester $to, ?SchoolClass $only = null): int
    {
        Gate::forUser($actor)->authorize('manageTimetable', $school);

        if ($from->school_id !== $school->id || $to->school_id !== $school->id || $from->id === $to->id || $from->academic_year_id !== $to->academic_year_id) {
            throw new InvalidArgumentException('Chỉ sao chép giữa hai học kỳ khác nhau của cùng một năm học.');
        }
        if ($only !== null) {
            $this->assertScope($school, $from, $only);
        }

        $busyClasses = TimetableEntry::query()->where('semester_id', $to->id)->distinct()->pluck('class_id')->all();

        $source = TimetableEntry::query()
            ->where('semester_id', $from->id)
            ->when($only !== null, fn ($q) => $q->where('class_id', $only->id))
            ->when($busyClasses !== [], fn ($q) => $q->whereNotIn('class_id', $busyClasses))
            ->get();

        $this->assertCopyable($source, $to);

        $now = now();
        $count = DB::transaction(function () use ($source, $school, $to, $now): int {
            foreach ($source->chunk(500) as $chunk) {
                DB::table('timetable_entries')->insert($chunk->map(fn (TimetableEntry $e): array => [
                    'school_id' => $school->id, 'semester_id' => $to->id, 'class_id' => $e->class_id,
                    'subject_id' => $e->subject_id, 'teacher_id' => $e->teacher_id, 'room_id' => $e->room_id,
                    'period_id' => $e->period_id, 'day_of_week' => $e->day_of_week,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }

            return $source->count();
        });

        if ($count > 0) {
            $changes = app(TimetableChangeService::class);
            $changes->notifyWeekly($actor, $to, $source->pluck('class_id')->unique()->values()->all());
            $this->log($actor, $school, ActivityAction::TimetableCopied, $to->id, [
                'from_semester_id' => $from->id, 'to_semester_id' => $to->id, 'class_id' => $only?->id, 'entries' => $count,
            ]);
        }

        return $count;
    }

    /**
     * Kiểm trước khi sao chép: giáo viên bị khóa, trùng giáo viên hoặc phòng ở học kỳ đích.
     * Có một tiết vướng thì không chép tiết nào.
     *
     * @param Collection<int, TimetableEntry> $source
     */
    private function assertCopyable(Collection $source, Semester $to): void
    {
        $source->load(['schoolClass:id,name', 'teacher:id,full_name,user_id', 'teacher.user:id,is_active', 'period:id,number']);
        $target = TimetableEntry::query()->where('semester_id', $to->id)->with('schoolClass:id,name')->get();
        $changes = app(TimetableChangeService::class);

        foreach ($source as $e) {
            $where = 'Lớp '.$e->schoolClass?->name.', '.self::DAYS[$e->day_of_week].', tiết '.$e->period?->number.': ';

            if ($e->teacher?->user?->is_active === false) {
                throw new TimetableConflictException($where.'giáo viên '.$e->teacher->full_name.' đang bị tạm khóa. Hãy phân công lại rồi sao chép.');
            }

            $same = $target->where('day_of_week', $e->day_of_week)->where('period_id', $e->period_id);
            $busy = $same->firstWhere('teacher_id', $e->teacher_id);
            if ($busy !== null) {
                throw new TimetableConflictException($where.'giáo viên '.$e->teacher?->full_name.' đã dạy lớp '.$busy->schoolClass?->name.' ở học kỳ đích. Chưa sao chép tiết nào.');
            }
            $room = $e->room_id === null ? null : $same->firstWhere('room_id', $e->room_id);
            if ($room !== null) {
                throw new TimetableConflictException($where.'phòng đã xếp cho lớp '.$room->schoolClass?->name.' ở học kỳ đích. Chưa sao chép tiết nào.');
            }

            $clash = $changes->clash($to->id, $e->day_of_week, $e->period_id, $e->teacher_id, $e->room_id, [$e->class_id]);
            if ($clash !== null) {
                throw new TimetableConflictException($where.$changes->clashMessage($clash));
            }
        }
    }

    private function assertScope(School $school, Semester $semester, SchoolClass $class): void
    {
        if ($semester->school_id !== $school->id || $class->school_id !== $school->id) {
            throw new InvalidArgumentException('Học kỳ hoặc lớp không thuộc trường này.');
        }
        if ($class->academic_year_id !== $semester->academic_year_id) {
            throw new InvalidArgumentException('Lớp này không thuộc năm học của học kỳ đã chọn.');
        }
    }

    private function assertFree(Semester $semester, SchoolClass $class, int $day, Period $period, int $teacherId, ?int $roomId): void
    {
        $base = fn () => TimetableEntry::query()
            ->where('semester_id', $semester->id)->where('day_of_week', $day)->where('period_id', $period->id)
            ->where('class_id', '!=', $class->id)->with('schoolClass:id,name');

        $teacherBusy = $base()->where('teacher_id', $teacherId)->first();
        if ($teacherBusy !== null) {
            throw new TimetableConflictException('Giáo viên này đã dạy lớp '.$teacherBusy->schoolClass?->name.' ở đúng tiết đó ('.self::DAYS[$day].', tiết '.$period->number.').');
        }

        if ($roomId !== null) {
            $roomBusy = $base()->where('room_id', $roomId)->first();
            if ($roomBusy !== null) {
                throw new TimetableConflictException('Phòng này đã được xếp cho lớp '.$roomBusy->schoolClass?->name.' ở đúng tiết đó.');
            }
        }
    }

    /** @param array<string, mixed> $details */
    private function log(User $actor, School $school, ActivityAction $action, int $subjectId, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'action' => $action->value,
            'subject_type' => 'timetable',
            'subject_id' => $subjectId,
            'details' => $details,
        ]);
    }
}
