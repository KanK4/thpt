<?php

namespace Database\Seeders;

use App\Enums\TimetableChangeType;
use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\SubjectLevel;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: thời khóa biểu của 12 lớp năm học đang chạy (cả hai học kỳ) và vài thay đổi theo ngày cho lớp đầu tiên.
 * Học thứ Hai đến thứ Sáu; sáng tiết 1-5, chiều tiết 6-7 (chỉ vào các buổi chiều của từng khối); mỗi ngày tối đa 7 tiết.
 * Mỗi lớp một phòng cố định; xếp tham lam để không trùng lớp, giáo viên (ba ràng buộc unique của timetable_entries).
 * Chạy lại được: xóa lịch cũ của các học kỳ năm đang chạy rồi nạp lại. Chạy sau AcademicSeeder và PeopleSeeder.
 */
class TimetableSeeder extends Seeder
{
    private const DAYS = [1, 2, 3, 4, 5];

    private const PERIODS = 10;

    private const MAX_PER_DAY = 7;

    private const MAX_SAME_SUBJECT_PER_DAY = 2;

    /** Số tuần học mỗi năm, dùng để đổi số tiết cả năm ra số tiết mỗi tuần. */
    private const WEEKS = 35;

    /** Môn ưu tiên xếp buổi chiều (theo mã môn). */
    private const AFTERNOON_SUBJECTS = ['GDTC', 'HDTN', 'GDQP', 'GDDP'];

    /** Các ngày có học chiều theo khối (1 = thứ Hai). */
    private const AFTERNOON_DAYS = [10 => [2, 4], 11 => [2, 4], 12 => [1, 3, 5]];

    private const MORNING = [1, 2, 3, 4, 5];

    private const AFTERNOON = [6, 7];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $semesters = Semester::where('academic_year_id', $year->id)->orderBy('number')->get();
        $classes = SchoolClass::where('academic_year_id', $year->id)->orderBy('id')->get();
        $rooms = Room::where('school_id', $year->school_id)->orderBy('id')->get()->values();
        $periodIds = Period::where('school_id', $year->school_id)->orderBy('number')->pluck('id', 'number');
        $subjectCodes = DB::table('subjects')->where('school_id', $year->school_id)->pluck('code', 'id');

        $weekly = SubjectLevel::all()->mapWithKeys(
            fn (SubjectLevel $level): array => [$level->subject_id.'-'.$level->grade_level => intdiv($level->periods_per_year, self::WEEKS)],
        );
        $assignments = TeachingAssignment::whereIn('class_id', $classes->modelKeys())->orderBy('subject_id')->get()->groupBy('class_id');

        $plan = $this->plan($classes, $rooms, $assignments, $weekly, $subjectCodes);

        TimetableEntry::whereIn('semester_id', $semesters->modelKeys())->delete();

        $now = now();
        foreach ($semesters as $semester) {
            $rows = array_map(fn (array $r): array => [
                'school_id' => $year->school_id,
                'semester_id' => $semester->id,
                'class_id' => $r['class_id'],
                'subject_id' => $r['subject_id'],
                'teacher_id' => $r['teacher_id'],
                'room_id' => $r['room_id'],
                'period_id' => $periodIds->get($r['period']),
                'day_of_week' => $r['day'],
                'created_at' => $now,
                'updated_at' => $now,
            ], $plan);

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('timetable_entries')->insert($chunk);
            }
        }

        $this->sampleChanges($semesters, $classes->first(), $rooms);
    }

    /**
     * @param Collection<int, SchoolClass> $classes
     * @param Collection<int, Room> $rooms
     * @param Collection<int, Collection<int, TeachingAssignment>> $assignments
     * @param Collection<string, int> $weekly
     * @param Collection<int, string> $subjectCodes
     * @return list<array{class_id: int, subject_id: int, teacher_id: int, room_id: int|null, day: int, period: int}>
     */
    private function plan(Collection $classes, Collection $rooms, Collection $assignments, Collection $weekly, Collection $subjectCodes): array
    {
        $teacherBusy = [];
        $plan = [];

        foreach ($classes->values() as $index => $class) {
            $roomId = $rooms->get($index)?->id;
            $afternoonDays = self::AFTERNOON_DAYS[$class->grade_level] ?? [2, 4];
            $classBusy = [];
            $perDay = array_fill_keys(self::DAYS, 0);
            $subjectDays = [];

            $lessons = $this->lessons($assignments->get($class->id, collect()), $weekly, $class->grade_level, $subjectCodes);

            foreach ($lessons as [$subjectId, $teacherId, $afternoon]) {
                $first = $afternoon ? 'afternoon' : 'morning';
                $second = $afternoon ? 'morning' : 'afternoon';
                $slot = null;

                foreach ([[$first, true], [$first, false], [$second, true], [$second, false], ['any', false]] as [$session, $strict]) {
                    $days = self::DAYS;
                    usort($days, fn (int $a, int $b): int => [$perDay[$a], $a] <=> [$perDay[$b], $b]);

                    foreach ($days as $day) {
                        if ($perDay[$day] >= self::MAX_PER_DAY) {
                            continue;
                        }

                        $sameToday = $subjectDays[$subjectId][$day] ?? 0;
                        if ($sameToday >= ($strict ? 1 : self::MAX_SAME_SUBJECT_PER_DAY)) {
                            continue;
                        }

                        foreach ($this->periodsFor($session, $day, $afternoonDays) as $period) {
                            $key = "{$day}-{$period}";

                            if (! isset($classBusy[$key]) && ! isset($teacherBusy[$teacherId][$key])) {
                                $slot = [$day, $period, $key];

                                break 4;
                            }
                        }
                    }
                }

                if ($slot === null) {
                    $this->command->warn("Không xếp được một tiết của lớp {$class->name} (môn {$subjectId}).");

                    continue;
                }

                [$day, $period, $key] = $slot;
                $classBusy[$key] = true;
                $teacherBusy[$teacherId][$key] = true;
                $perDay[$day]++;
                $subjectDays[$subjectId][$day] = ($subjectDays[$subjectId][$day] ?? 0) + 1;

                $plan[] = [
                    'class_id' => $class->id,
                    'subject_id' => $subjectId,
                    'teacher_id' => $teacherId,
                    'room_id' => $roomId,
                    'day' => $day,
                    'period' => $period,
                ];
            }
        }

        return $plan;
    }

    /**
     * Các tiết có thể xếp trong một ngày theo buổi.
     *
     * @param list<int> $afternoonDays
     * @return list<int>
     */
    private function periodsFor(string $session, int $day, array $afternoonDays): array
    {
        return match ($session) {
            'morning' => self::MORNING,
            'afternoon' => in_array($day, $afternoonDays, true) ? self::AFTERNOON : [],
            default => range(1, self::PERIODS),
        };
    }

    /**
     * Các tiết trong tuần của một lớp, xen kẽ các môn (vòng tròn) để môn nhiều tiết không dồn lại.
     * Môn ưu tiên buổi chiều được xếp trước để chiếm chỗ buổi chiều.
     *
     * @param Collection<int, TeachingAssignment> $assignments
     * @param Collection<string, int> $weekly
     * @param Collection<int, string> $subjectCodes
     * @return list<array{0: int, 1: int, 2: bool}> [môn, giáo viên, ưu tiên chiều]
     */
    private function lessons(Collection $assignments, Collection $weekly, int $grade, Collection $subjectCodes): array
    {
        $remaining = [];

        foreach ($assignments as $assignment) {
            $count = $weekly->get($assignment->subject_id.'-'.$grade, 0);

            if ($count > 0) {
                $afternoon = in_array($subjectCodes->get($assignment->subject_id), self::AFTERNOON_SUBJECTS, true);
                $remaining[] = [$assignment->subject_id, $assignment->teacher_id, $count, $afternoon];
            }
        }

        usort($remaining, fn (array $a, array $b): int => [! $a[3], $a[0]] <=> [! $b[3], $b[0]]);

        $lessons = [];

        do {
            $added = false;

            foreach ($remaining as &$item) {
                if ($item[2] > 0) {
                    $lessons[] = [$item[0], $item[1], $item[3]];
                    $item[2]--;
                    $added = true;
                }
            }
            unset($item);
        } while ($added);

        return $lessons;
    }

    /**
     * Ba thay đổi mẫu cho lớp đầu tiên trong ngày hôm nay (thứ Bảy hoặc Chủ nhật thì lấy thứ Hai kế tiếp): nghỉ, dạy thay, đổi phòng.
     *
     * @param Collection<int, Semester> $semesters
     * @param Collection<int, Room> $rooms
     */
    private function sampleChanges(Collection $semesters, ?SchoolClass $class, Collection $rooms): void
    {
        if ($class === null) {
            return;
        }

        $date = today();
        if ($date->dayOfWeekIso >= 6) {
            $date = $date->next(1);
        }

        $semester = $semesters->first(fn (Semester $s): bool => $s->start_date->lte($date) && $s->end_date->gte($date));
        if ($semester === null) {
            return;
        }

        $entries = TimetableEntry::where('semester_id', $semester->id)
            ->where('class_id', $class->id)
            ->where('day_of_week', $date->dayOfWeekIso)
            ->orderBy('period_id')
            ->get()
            ->values();

        $base = ['school_id' => $class->school_id, 'change_date' => $date->toDateString()];

        if ($first = $entries->get(0)) {
            TimetableChange::create($base + [
                'timetable_entry_id' => $first->id,
                'type' => TimetableChangeType::Cancelled,
                'note' => 'Giáo viên bận việc đột xuất, học sinh tự học.',
            ]);
        }

        if ($second = $entries->get(1)) {
            $substitute = Teacher::where('school_id', $class->school_id)->where('id', '!=', $second->teacher_id)->orderBy('id')->first();

            if ($substitute !== null) {
                TimetableChange::create($base + [
                    'timetable_entry_id' => $second->id,
                    'type' => TimetableChangeType::Substitute,
                    'new_teacher_id' => $substitute->id,
                    'note' => 'Giáo viên dạy thay.',
                ]);
            }
        }

        $third = $entries->get(2);
        $newRoom = $rooms->last();

        if ($third !== null && $newRoom !== null && $third->room_id !== $newRoom->id) {
            TimetableChange::create($base + [
                'timetable_entry_id' => $third->id,
                'type' => TimetableChangeType::RoomChanged,
                'new_room_id' => $newRoom->id,
                'note' => 'Chuyển sang phòng khác.',
            ]);
        }
    }
}