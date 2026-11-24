<?php

namespace App\Services\Timetable;

use App\Models\ClassStudent;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use Carbon\CarbonInterface;

/**
 * Lịch học một ngày của học sinh: lớp của học sinh trong năm học chứa ngày đó, học kỳ chứa ngày đó,
 * các tiết lặp hàng tuần (timetable_entries) rồi áp thay đổi riêng ngày đó (timetable_changes).
 * Không kiểm quyền: quyền xem do route (can:view,student).
 */
final class TimetableService
{
    /** @return list<TimetableLesson> theo số tiết tăng dần; rỗng nếu không có lớp, học kỳ hoặc tiết nào */
    public function forDay(Student $student, CarbonInterface $date): array
    {
        $classId = ClassStudent::query()
            ->where('student_id', $student->id)
            ->whereHas('academicYear', fn ($year) => $year
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date))
            ->value('class_id');

        if ($classId === null) {
            return [];
        }

        $semesterId = Semester::query()
            ->where('school_id', $student->school_id)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->value('id');

        if ($semesterId === null) {
            return [];
        }

        $entries = TimetableEntry::query()
            ->where('semester_id', $semesterId)
            ->where('class_id', $classId)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->with([
                'period:id,number,start_time,end_time',
                'subject:id,name',
                'teacher:id,full_name',
                'room:id,name',
                'changes' => fn ($query) => $query
                    ->whereDate('change_date', $date)
                    ->with(['newTeacher:id,full_name', 'newRoom:id,name']),
            ])
            ->get()
            ->sortBy(fn (TimetableEntry $entry): int => $entry->period->number)
            ->values();

        return $entries->map(fn (TimetableEntry $entry): TimetableLesson => $this->lesson($entry))->all();
    }

    private function lesson(TimetableEntry $entry): TimetableLesson
    {
        /** @var TimetableChange|null $change */
        $change = $entry->getRelation('changes')->first();

        $status = TimetableLesson::NORMAL;
        $teacher = $entry->teacher->full_name;
        $room = $entry->room?->name;

        if ($change !== null) {
            switch ($change->type->value) {
                case TimetableLesson::CANCELLED:
                    $status = TimetableLesson::CANCELLED;

                    break;
                case TimetableLesson::SUBSTITUTE:
                    $status = TimetableLesson::SUBSTITUTE;
                    $teacher = $change->newTeacher?->full_name ?? $teacher;

                    break;
                case TimetableLesson::ROOM_CHANGED:
                    $status = TimetableLesson::ROOM_CHANGED;
                    $room = $change->newRoom?->name ?? $room;

                    break;
            }
        }

        return new TimetableLesson(
            $entry->id,
            $entry->period->number,
            substr((string) $entry->period->start_time, 0, 5),
            substr((string) $entry->period->end_time, 0, 5),
            $entry->subject->name,
            $teacher,
            $room,
            $status,
            $change?->note,
        );
    }
}