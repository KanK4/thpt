<?php

namespace App\Services\Timetable;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Nhập thời khóa biểu lớp từ CSV cho MỘT học kỳ. Cột: lop, thu, tiet, mon, ma_gv, phong (phong không bắt buộc).
 * thu: 2 đến 7 (thứ Hai đến thứ Bảy) hoặc CN. mon: mã môn hoặc tên môn. ma_gv: mã giáo viên.
 * Quy tắc: lớp nào có trong tệp thì THAY TOÀN BỘ thời khóa biểu của lớp đó ở học kỳ này; lớp không có trong tệp giữ nguyên.
 * preview() chỉ đọc và kiểm tra (không ghi CSDL); apply() ghi trong một transaction.
 */
final class TimetableCsvImporter
{
    public const HEADER = ['lop', 'thu', 'tiet', 'mon', 'ma_gv', 'phong'];

    /**
     * @return array{rows: list<array<string,mixed>>, errors: list<array{line:int,message:string}>, classes: list<string>, total: int}
     */
    public function preview(string $content, School $school, Semester $semester): array
    {
        $errors = [];
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', $content) ?: [], fn (string $l): bool => trim($l) !== ''));

        if ($lines === []) {
            return $this->result([], [['line' => 1, 'message' => 'Tệp trống.']], 0);
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h): string => strtolower(trim((string) $h)), str_getcsv($lines[0], $delimiter));
        $index = array_flip($header);

        foreach (['lop', 'thu', 'tiet', 'mon', 'ma_gv'] as $required) {
            if (! isset($index[$required])) {
                $errors[] = ['line' => 1, 'message' => "Thiếu cột bắt buộc \"{$required}\" ở dòng tiêu đề."];
            }
        }
        if ($errors !== []) {
            return $this->result([], $errors, 0);
        }

        $dataLines = array_slice($lines, 1);
        $max = (int) config('import.timetable.max_rows', 3000);
        if (count($dataLines) > $max) {
            return $this->result([], [['line' => 1, 'message' => "Tệp có quá nhiều dòng (tối đa {$max} dòng dữ liệu)."]], count($dataLines));
        }

        $classes = SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $semester->academic_year_id)->get()->keyBy(fn (SchoolClass $c): string => mb_strtolower($c->name));
        $subjects = Subject::query()->where('school_id', $school->id)->get();
        $subjectByKey = [];
        foreach ($subjects as $subject) {
            $subjectByKey[mb_strtolower($subject->code)] = $subject;
            $subjectByKey[mb_strtolower($subject->name)] ??= $subject;
        }
        $teachers = Teacher::query()->where('school_id', $school->id)->with('user:id,is_active')->get()->keyBy(fn (Teacher $t): string => mb_strtolower($t->teacher_code));
        $rooms = Room::query()->where('school_id', $school->id)->get()->keyBy(fn (Room $r): string => mb_strtolower($r->name));
        $periods = Period::query()->where('school_id', $school->id)->get()->keyBy('number');
        $assigned = TeachingAssignment::query()->whereIn('class_id', $classes->pluck('id'))->get()
            ->mapWithKeys(fn (TeachingAssignment $a): array => [$a->class_id.'-'.$a->subject_id.'-'.$a->teacher_id => true]);

        $rows = [];
        $seen = ['class' => [], 'teacher' => [], 'room' => []];

        foreach ($dataLines as $i => $line) {
            $n = $i + 2;
            $cells = str_getcsv($line, $delimiter);
            $get = fn (string $col): string => trim((string) ($cells[$index[$col] ?? -1] ?? ''));
            $problems = [];

            $class = $classes->get(mb_strtolower($get('lop')));
            if ($class === null) {
                $problems[] = 'Không tìm thấy lớp "'.$get('lop').'" trong năm học của học kỳ này.';
            }

            $dayRaw = strtoupper($get('thu'));
            $day = $dayRaw === 'CN' ? 7 : (ctype_digit($dayRaw) && (int) $dayRaw >= 2 && (int) $dayRaw <= 7 ? (int) $dayRaw - 1 : null);
            if ($day === null) {
                $problems[] = 'Cột thu phải là 2 đến 7 hoặc CN.';
            }

            $period = ctype_digit($get('tiet')) ? $periods->get((int) $get('tiet')) : null;
            if ($period === null) {
                $problems[] = 'Tiết "'.$get('tiet').'" chưa được khai báo.';
            }

            $subject = $subjectByKey[mb_strtolower($get('mon'))] ?? null;
            if ($subject === null) {
                $problems[] = 'Không tìm thấy môn "'.$get('mon').'".';
            }

            $teacher = $teachers->get(mb_strtolower($get('ma_gv')));
            if ($teacher === null) {
                $problems[] = 'Không tìm thấy giáo viên có mã "'.$get('ma_gv').'".';
            }

            if ($teacher?->user?->is_active === false) {
                $problems[] = "Giáo viên {$teacher->full_name} đang bị tạm khóa.";
            }

            $room = null;
            if ($get('phong') !== '') {
                $room = $rooms->get(mb_strtolower($get('phong')));
                if ($room === null) {
                    $problems[] = 'Không tìm thấy phòng "'.$get('phong').'".';
                }
            }

            if ($class && $subject && $teacher && ! isset($assigned[$class->id.'-'.$subject->id.'-'.$teacher->id])) {
                $problems[] = "Giáo viên {$teacher->full_name} chưa được phân công dạy môn {$subject->name} lớp {$class->name}.";
            }

            if ($class && $day && $period) {
                $slot = $day.'-'.$period->id;
                if (isset($seen['class'][$class->id.'-'.$slot])) {
                    $problems[] = "Lớp {$class->name} bị xếp hai môn cùng một tiết (trùng dòng {$seen['class'][$class->id.'-'.$slot]}).";
                }
                $seen['class'][$class->id.'-'.$slot] ??= $n;
                if ($teacher) {
                    if (isset($seen['teacher'][$teacher->id.'-'.$slot])) {
                        $problems[] = "Giáo viên {$teacher->full_name} bị xếp hai lớp cùng một tiết (trùng dòng {$seen['teacher'][$teacher->id.'-'.$slot]}).";
                    }
                    $seen['teacher'][$teacher->id.'-'.$slot] ??= $n;
                }
                if ($room) {
                    if (isset($seen['room'][$room->id.'-'.$slot])) {
                        $problems[] = "Phòng {$room->name} bị xếp hai lớp cùng một tiết (trùng dòng {$seen['room'][$room->id.'-'.$slot]}).";
                    }
                    $seen['room'][$room->id.'-'.$slot] ??= $n;
                }
            }

            foreach ($problems as $message) {
                $errors[] = ['line' => $n, 'message' => $message];
            }

            if ($problems === []) {
                $rows[] = [
                    'line' => $n, 'class_id' => $class->id, 'class_name' => $class->name, 'day' => $day,
                    'period_id' => $period->id, 'period_number' => $period->number,
                    'subject_id' => $subject->id, 'subject_name' => $subject->name,
                    'teacher_id' => $teacher->id, 'teacher_name' => $teacher->full_name,
                    'room_id' => $room?->id, 'room_name' => $room?->name,
                ];
            }
        }

        foreach ($this->conflictsWithOtherClasses($semester, $rows) as $error) {
            $errors[] = $error;
        }

        return $this->result($rows, $errors, count($dataLines));
    }

    /**
     * Ghi các dòng đã kiểm tra: thay toàn bộ thời khóa biểu của các lớp có trong tệp.
     *
     * @param list<array<string,mixed>> $rows kết quả preview()['rows'], phải không có lỗi
     * @return int số tiết đã ghi
     */
    public function apply(User $actor, School $school, Semester $semester, array $rows): int
    {
        Gate::forUser($actor)->authorize('manageTimetable', $school);

        if ($semester->school_id !== $school->id || $rows === []) {
            return 0;
        }

        $classIds = array_values(array_unique(array_map(fn (array $r): int => (int) $r['class_id'], $rows)));
        $now = now();

        $before = $this->signatures($semester, $classIds);

        DB::transaction(function () use ($actor, $school, $semester, $rows, $classIds, $now): void {
            $changes = app(TimetableChangeService::class);
            $upcoming = $changes->upcoming(TimetableEntry::query()->where('semester_id', $semester->id)
                ->whereIn('class_id', $classIds)->pluck('id')->all());

            TimetableEntry::query()->where('semester_id', $semester->id)->whereIn('class_id', $classIds)->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('timetable_entries')->insert(array_map(fn (array $r): array => [
                    'school_id' => $school->id, 'semester_id' => $semester->id, 'class_id' => $r['class_id'],
                    'subject_id' => $r['subject_id'], 'teacher_id' => $r['teacher_id'], 'room_id' => $r['room_id'],
                    'period_id' => $r['period_id'], 'day_of_week' => $r['day'],
                    'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }

            // Tiết giữ nguyên môn và giáo viên thì giữ lịch dạy thay, đổi phòng, nghỉ; còn lại báo đã hủy.
            foreach ($upcoming as $change) {
                $old = $change->entry;
                $new = TimetableEntry::query()->where('semester_id', $semester->id)->where('class_id', $old->class_id)
                    ->where('day_of_week', $old->day_of_week)->where('period_id', $old->period_id)
                    ->where('subject_id', $old->subject_id)->where('teacher_id', $old->teacher_id)->first();

                if ($new === null) {
                    $changes->notify($actor, $old, $change->change_date, 'đã hủy thay đổi đã báo trước đó vì thời khóa biểu vừa được xếp lại', $change->new_teacher_id);

                    continue;
                }

                $copy = $change->replicate();
                $copy->timetable_entry_id = $new->id;
                $copy->save();
            }
        });

        $after = $this->signatures($semester, $classIds);
        $changed = array_values(array_filter($classIds, fn (int $id): bool => ($before[$id] ?? '') !== ($after[$id] ?? '')));
        app(TimetableChangeService::class)->notifyWeekly($actor, $semester, $changed);

        ActivityLog::query()->create([
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'action' => ActivityAction::TimetableImported->value,
            'subject_type' => 'semester',
            'subject_id' => $semester->id,
            'details' => ['semester_id' => $semester->id, 'classes' => count($classIds), 'entries' => count($rows)],
        ]);

        return count($rows);
    }

    /**
     * Dấu của lịch tuần từng lớp, để biết lớp nào thật sự đổi sau khi nhập.
     *
     * @param list<int> $classIds
     * @return array<int, string>
     */
    private function signatures(Semester $semester, array $classIds): array
    {
        return TimetableEntry::query()->where('semester_id', $semester->id)->whereIn('class_id', $classIds)
            ->orderBy('day_of_week')->orderBy('period_id')->get()->groupBy('class_id')
            ->map(fn ($entries): string => $entries->map(fn (TimetableEntry $e): string => implode('.', [$e->day_of_week, $e->period_id, $e->subject_id, $e->teacher_id, $e->room_id]))->implode('|'))
            ->all();
    }

    /**
     * Giáo viên hoặc phòng trong tệp đang bận ở một lớp KHÔNG nằm trong tệp (lớp đó được giữ nguyên).
     *
     * @param list<array<string,mixed>> $rows
     * @return list<array{line:int,message:string}>
     */
    private function conflictsWithOtherClasses(Semester $semester, array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $classIds = array_values(array_unique(array_map(fn (array $r): int => (int) $r['class_id'], $rows)));
        $teacherIds = array_values(array_unique(array_map(fn (array $r): int => (int) $r['teacher_id'], $rows)));
        $roomIds = array_values(array_filter(array_unique(array_map(fn (array $r): ?int => $r['room_id'], $rows))));

        $others = TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->whereNotIn('class_id', $classIds)
            ->where(fn ($q) => $q->whereIn('teacher_id', $teacherIds)->when($roomIds !== [], fn ($w) => $w->orWhereIn('room_id', $roomIds)))
            ->with('schoolClass:id,name')
            ->get();

        $byTeacher = [];
        $byRoom = [];
        foreach ($others as $e) {
            $byTeacher[$e->teacher_id.'-'.$e->day_of_week.'-'.$e->period_id] = $e->schoolClass?->name;
            if ($e->room_id !== null) {
                $byRoom[$e->room_id.'-'.$e->day_of_week.'-'.$e->period_id] = $e->schoolClass?->name;
            }
        }

        $errors = [];
        $changes = app(TimetableChangeService::class);
        foreach ($rows as $r) {
            $clash = $changes->clash($semester->id, (int) $r['day'], (int) $r['period_id'], (int) $r['teacher_id'], $r['room_id'], [(int) $r['class_id']]);
            if ($clash !== null) {
                $errors[] = ['line' => $r['line'], 'message' => $changes->clashMessage($clash)];
            }

            $slot = $r['day'].'-'.$r['period_id'];
            if (isset($byTeacher[$r['teacher_id'].'-'.$slot])) {
                $errors[] = ['line' => $r['line'], 'message' => "Giáo viên {$r['teacher_name']} đang dạy lớp {$byTeacher[$r['teacher_id'].'-'.$slot]} (không có trong tệp) ở đúng tiết này."];
            }
            if ($r['room_id'] !== null && isset($byRoom[$r['room_id'].'-'.$slot])) {
                $errors[] = ['line' => $r['line'], 'message' => "Phòng {$r['room_name']} đang được lớp {$byRoom[$r['room_id'].'-'.$slot]} (không có trong tệp) dùng ở đúng tiết này."];
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @param list<array{line:int,message:string}> $errors
     * @return array{rows: list<array<string,mixed>>, errors: list<array{line:int,message:string}>, classes: list<string>, total: int}
     */
    private function result(array $rows, array $errors, int $total): array
    {
        $classes = array_values(array_unique(array_map(fn (array $r): string => (string) $r['class_name'], $rows)));
        sort($classes, SORT_NATURAL);

        return ['rows' => $rows, 'errors' => $errors, 'classes' => $classes, 'total' => $total];
    }
}
