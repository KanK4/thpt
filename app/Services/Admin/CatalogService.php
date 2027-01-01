<?php

namespace App\Services\Admin;

use App\Enums\ActivityAction;
use App\Enums\ScoreType;
use App\Services\Grading\GradeCalculator;
use App\Enums\SubjectType;
use App\Models\ActivityLog;
use App\Models\Combination;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT admin tạo, sửa, xóa môn học (kèm số tiết cả năm từng khối), tiết học và phòng học của trường.
 * Mỗi thao tác kiểm quyền bằng SchoolPolicy::manageCatalog, chạy trong transaction và ghi activity_logs.
 * Xóa mục đang được dùng (đã xếp tiết, đã có điểm, nằm trong tổ hợp...) bị từ chối, không làm mất dữ liệu.
 */
final class CatalogService
{
    private const PRESET_TIMES = [
        1 => ['07:00', '07:45'], 2 => ['07:50', '08:35'], 3 => ['08:55', '09:40'], 4 => ['09:45', '10:30'], 5 => ['10:35', '11:20'],
        6 => ['13:30', '14:15'], 7 => ['14:20', '15:05'], 8 => ['15:25', '16:10'], 9 => ['16:15', '17:00'], 10 => ['17:05', '17:50'],
    ];

    private const PRESET_COMBINATIONS = [
        ['A00', 'Toán, Vật lí, Hóa học', ['TOAN', 'LY', 'HOA']],
        ['A01', 'Toán, Vật lí, Tiếng Anh', ['TOAN', 'LY', 'ANH']],
        ['B00', 'Toán, Hóa học, Sinh học', ['TOAN', 'HOA', 'SINH']],
        ['C00', 'Ngữ văn, Lịch sử, Địa lí', ['VAN', 'SU', 'DIA']],
        ['D01', 'Toán, Ngữ văn, Tiếng Anh', ['TOAN', 'VAN', 'ANH']],
    ];

    /**
     * @param array{code?: string, name: string, type: string, is_elective: bool, levels: array<int, ?int>} $data
     */
    public function saveSubject(User $actor, ?Subject $subject, array $data): Subject
    {
        return DB::transaction(function () use ($actor, $subject, $data): Subject {
            $school = $this->school($actor);

            if ($subject === null) {
                if (Subject::query()->where('school_id', $school->id)->where('code', $data['code'])->exists()) {
                    throw ValidationException::withMessages(['code' => "Mã môn {$data['code']} đã có."]);
                }

                $subject = Subject::create(['school_id' => $school->id, 'code' => $data['code']] + $this->subjectFields($data));
            } else {
                $subject = $this->own(Subject::query(), $school)->findOrFail($subject->id);
                $this->assertTypeChangeable($subject, SubjectType::from($data['type']));
                $subject->update($this->subjectFields($data));
            }

            $this->assertNoScoreLost($subject, $data['levels']);

            foreach ($data['levels'] as $grade => $periods) {
                if ($periods === null) {
                    SubjectLevel::query()->where('subject_id', $subject->id)->where('grade_level', $grade)->delete();
                } else {
                    SubjectLevel::query()->updateOrCreate(['subject_id' => $subject->id, 'grade_level' => $grade], ['periods_per_year' => $periods]);
                }
            }

            $this->log($actor, $school, 'subject', $subject->id, ['name' => $subject->name]);

            return $subject;
        });
    }

    /** Đổi loại môn khi đã có điểm hoặc kết quả Đạt / Chưa đạt thì dữ liệu cũ sẽ không hiện nữa. */
    private function assertTypeChangeable(Subject $subject, SubjectType $type): void
    {
        if ($subject->type === $type) {
            return;
        }

        $table = $subject->type === SubjectType::Scored ? 'scores' : 'comment_results';

        if (DB::table($table)->where('subject_id', $subject->id)->exists()) {
            $what = $table === 'scores' ? 'điểm' : 'kết quả Đạt / Chưa đạt';

            throw ValidationException::withMessages(['type' => "Môn {$subject->name} đã có {$what} nên không đổi loại môn được."]);
        }
    }

    /**
     * Chặn việc đổi số tiết làm mất cột điểm đã nhập: bỏ khối đã có điểm,
     * hoặc giảm tới mức số cột thường xuyên ít hơn cột cao nhất đã có điểm.
     *
     * @param array<int, ?int> $levels
     */
    private function assertNoScoreLost(Subject $subject, array $levels): void
    {
        $calculator = GradeCalculator::fromConfig();

        foreach ($levels as $grade => $periods) {
            $scores = DB::table('scores')
                ->join('semesters', 'semesters.id', '=', 'scores.semester_id')
                ->join('class_students', fn ($j) => $j->on('class_students.student_id', '=', 'scores.student_id')
                    ->on('class_students.academic_year_id', '=', 'semesters.academic_year_id'))
                ->join('classes', 'classes.id', '=', 'class_students.class_id')
                ->where('scores.subject_id', $subject->id)
                ->where('classes.grade_level', $grade);

            if ($periods === null) {
                if ($scores->exists()) {
                    throw ValidationException::withMessages(["levels.{$grade}" => "Môn {$subject->name} khối {$grade} đã có điểm nên không bỏ số tiết được."]);
                }

                continue;
            }

            $columns = $calculator->regularCount($periods);
            $used = (int) $scores->where('scores.type', ScoreType::Regular->value)->max('scores.seq');

            if ($used > $columns) {
                throw ValidationException::withMessages(["levels.{$grade}" => "Môn {$subject->name} khối {$grade} đã có điểm thường xuyên ở cột {$used}, số tiết mới chỉ còn {$columns} cột."]);
            }
        }
    }

    public function deleteSubject(User $actor, Subject $subject): void
    {
        DB::transaction(function () use ($actor, $subject): void {
            $school = $this->school($actor);
            $subject = $this->own(Subject::query(), $school)->findOrFail($subject->id);

            if ($subject->combinations()->exists()) {
                throw ValidationException::withMessages(['delete' => "Môn {$subject->name} nằm trong tổ hợp xét tuyển nên chưa xóa được."]);
            }

            // Khóa ngoại của phân công tự xóa theo môn, nên phải chặn ở đây.
            if (DB::table('teaching_assignments')->where('subject_id', $subject->id)->exists()) {
                throw ValidationException::withMessages(['delete' => "Môn {$subject->name} đang được phân công cho giáo viên nên không xóa được. Hãy bỏ phân công ở trang Lớp trước."]);
            }

            $this->guardDelete(fn () => $subject->delete(), "Môn {$subject->name} đã được phân công, xếp tiết hoặc có điểm nên không xóa được.");
            $this->log($actor, $school, 'subject_deleted', $subject->id, ['name' => $subject->name]);
        });
    }

    /** @param array{number: int, start_time: string, end_time: string} $data */
    public function savePeriod(User $actor, ?Period $period, array $data): Period
    {
        return DB::transaction(function () use ($actor, $period, $data): Period {
            $school = $this->school($actor);
            $taken = Period::query()->where('school_id', $school->id)->where('number', $data['number'])
                ->when($period !== null, fn ($q) => $q->where('id', '!=', $period->id))->exists();

            if ($taken) {
                throw ValidationException::withMessages(['number' => "Tiết {$data['number']} đã có."]);
            }

            if ($period === null) {
                $period = Period::create(['school_id' => $school->id] + $data);
            } else {
                $period = $this->own(Period::query(), $school)->findOrFail($period->id);
                $period->update($data);
            }

            $this->log($actor, $school, 'period', $period->id, ['name' => 'Tiết '.$period->number]);

            return $period;
        });
    }

    public function deletePeriod(User $actor, Period $period): void
    {
        DB::transaction(function () use ($actor, $period): void {
            $school = $this->school($actor);
            $period = $this->own(Period::query(), $school)->findOrFail($period->id);

            $this->guardDelete(fn () => $period->delete(), "Tiết {$period->number} đã có trong thời khóa biểu hoặc điểm danh nên không xóa được.");
            $this->log($actor, $school, 'period_deleted', $period->id, ['name' => 'Tiết '.$period->number]);
        });
    }

    /** @param array{name: string, capacity: ?int} $data */
    public function saveRoom(User $actor, ?Room $room, array $data): Room
    {
        return DB::transaction(function () use ($actor, $room, $data): Room {
            $school = $this->school($actor);
            $taken = Room::query()->where('school_id', $school->id)->where('name', $data['name'])
                ->when($room !== null, fn ($q) => $q->where('id', '!=', $room->id))->exists();

            if ($taken) {
                throw ValidationException::withMessages(['name' => "Phòng {$data['name']} đã có."]);
            }

            if ($room === null) {
                $room = Room::create(['school_id' => $school->id] + $data);
            } else {
                $room = $this->own(Room::query(), $school)->findOrFail($room->id);
                $room->update($data);
            }

            $this->log($actor, $school, 'room', $room->id, ['name' => $room->name]);

            return $room;
        });
    }

    /** Xóa phòng: các tiết đã xếp ở phòng này chuyển về "chưa xếp phòng" (khóa ngoại tự đặt rỗng). */
    public function deleteRoom(User $actor, Room $room): void
    {
        DB::transaction(function () use ($actor, $room): void {
            $school = $this->school($actor);
            $room = $this->own(Room::query(), $school)->findOrFail($room->id);

            if (\App\Models\TimetableChange::query()->where('new_room_id', $room->id)->whereDate('change_date', '>=', today())->exists()) {
                throw ValidationException::withMessages(['delete' => "Phòng {$room->name} đang là phòng đổi tới trong lịch sắp tới. Hãy hủy thay đổi đó trước."]);
            }

            $room->delete();
            $this->log($actor, $school, 'room_deleted', $room->id, ['name' => $room->name]);
        });
    }

    /**
     * Nạp bộ mẫu THPT: các môn học chuẩn (kèm số tiết khối 10, 11, 12), 10 tiết học trong ngày và 5 tổ hợp xét tuyển.
     * Chỉ THÊM cái còn thiếu theo mã, không sửa hay xóa cái đã có.
     *
     * @return array{subjects: int, periods: int, combinations: int}
     */
    public function applyPreset(User $actor): array
    {
        return DB::transaction(function () use ($actor): array {
            $school = $this->school($actor);
            $added = ['subjects' => 0, 'periods' => 0, 'combinations' => 0];

            foreach (AcademicSeeder::SUBJECTS as [$code, $name, $type, $periods]) {
                if (Subject::query()->where('school_id', $school->id)->where('code', $code)->exists()) {
                    continue;
                }

                $subject = Subject::create(['school_id' => $school->id, 'code' => $code, 'name' => $name, 'type' => $type, 'is_elective' => false]);
                foreach ([10, 11, 12] as $grade) {
                    SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => $periods]);
                }
                $added['subjects']++;
            }

            foreach (self::PRESET_TIMES as $number => [$start, $end]) {
                if (! Period::query()->where('school_id', $school->id)->where('number', $number)->exists()) {
                    Period::create(['school_id' => $school->id, 'number' => $number, 'start_time' => $start, 'end_time' => $end]);
                    $added['periods']++;
                }
            }

            // Tổ hợp dùng chung toàn hệ thống: chỉ thêm khi chưa có mã và đủ môn.
            $ids = Subject::query()->where('school_id', $school->id)->pluck('id', 'code');
            foreach (self::PRESET_COMBINATIONS as [$code, $name, $codes]) {
                if (Combination::query()->where('code', $code)->exists() || $ids->only($codes)->count() !== count($codes)) {
                    continue;
                }

                Combination::create(['code' => $code, 'name' => $name])->subjects()->attach($ids->only($codes)->values()->all());
                $added['combinations']++;
            }

            $this->log($actor, $school, 'preset', $school->id, ['count' => array_sum($added)]);

            return $added;
        });
    }

    /** @param array{name: string, type: string, is_elective: bool} $data */
    private function subjectFields(array $data): array
    {
        return [
            'name' => $data['name'],
            'type' => SubjectType::from($data['type']),
            'is_elective' => (bool) $data['is_elective'],
        ];
    }

    private function school(User $actor): School
    {
        $school = School::query()->lockForUpdate()->findOrFail($actor->school_id);
        Gate::forUser($actor)->authorize('manageCatalog', $school);

        return $school;
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     * @param \Illuminate\Database\Eloquent\Builder<T> $query
     * @return \Illuminate\Database\Eloquent\Builder<T>
     */
    private function own($query, School $school)
    {
        return $query->where('school_id', $school->id);
    }

    private function guardDelete(callable $delete, string $message): void
    {
        try {
            DB::transaction($delete);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23000') {
                throw ValidationException::withMessages(['delete' => $message]);
            }

            throw $e;
        }
    }

    /** @param array<string, mixed> $details */
    private function log(User $actor, School $school, string $what, int $id, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $school->id,
            'user_id' => $actor->id,
            'action' => ActivityAction::CatalogChanged->value,
            'subject_type' => 'catalog',
            'subject_id' => $id,
            'details' => ['what' => $what] + $details,
        ]);
    }
}
