<?php

namespace App\Support;

use App\Enums\Role;
use App\Enums\StudentStatus;
use App\Models\Period;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Timetable\TimetableAdminService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Đổi cột details (JSON) của nhật ký thành các dòng tiếng Việt. Tên chỉ tra trong trường đang xem. */
final class ActivityDetails
{
    private const LABELS = [
        'class' => 'Lớp', 'class_id' => 'Lớp', 'subject' => 'Môn', 'subject_id' => 'Môn',
        'teacher_id' => 'Giáo viên', 'homeroom_teacher_id' => 'Giáo viên chủ nhiệm', 'room_id' => 'Phòng',
        'period_id' => 'Tiết', 'period' => 'Tiết', 'day' => 'Ngày', 'date' => 'Ngày',
        'semester_id' => 'Học kỳ', 'from_semester_id' => 'Từ học kỳ', 'to_semester_id' => 'Đến học kỳ',
        'semester_number' => 'Học kỳ', 'number' => 'Học kỳ',
        'count' => 'Số lượng', 'saved' => 'Số dòng đã lưu', 'deleted' => 'Số dòng đã xóa',
        'recipients' => 'Số người nhận', 'audience' => 'Người nhận', 'entries' => 'Số tiết', 'classes' => 'Số lớp',
        'excused' => 'Vắng có phép', 'unexcused' => 'Vắng không phép', 'late' => 'Đi muộn',
        'username' => 'Tài khoản', 'role' => 'Vai trò', 'reason' => 'Lý do', 'was_locked_at' => 'Đã khóa lúc',
        'drafts_remaining' => 'Điểm còn ở dạng nháp', 'created' => 'Tạo lớp', 'assignments' => 'Phân công môn',
        'to' => 'Chuyển đến lớp', 'students' => 'Số học sinh', 'enabled' => 'Trạng thái', 'year' => 'Năm học',
        'what' => 'Mục', 'name' => 'Tên', 'status' => 'Tình trạng', 'changed' => 'Số thông tin đã sửa',
    ];

    /** Mã nội bộ, người đọc không cần. */
    private const HIDDEN = ['announcement_id', 'academic_year_id'];

    private const AUDIENCES = [
        'all' => 'Tất cả', 'teachers' => 'Giáo viên', 'students' => 'Học sinh', 'parents' => 'Phụ huynh',
        'guardians' => 'Phụ huynh', 'class_all' => 'Cả lớp', 'class_students' => 'Học sinh của lớp',
        'class_parents' => 'Phụ huynh của lớp', 'class_teachers' => 'Giáo viên của lớp',
    ];

    /** @var array<string, Collection<int, string>> */
    private array $names;

    /** @param Collection<int, \App\Models\ActivityLog> $logs */
    public function __construct(int $schoolId, Collection $logs)
    {
        $ids = fn (string ...$keys): array => $logs
            ->flatMap(fn ($log) => array_map(fn (string $k) => $log->details[$k] ?? null, $keys))
            ->filter()->unique()->values()->all();
        $find = fn (string $model, array $wanted) => $model::query()->where('school_id', $schoolId)->whereIn('id', $wanted);

        $this->names = [
            'class' => $find(SchoolClass::class, $ids('class_id'))->pluck('name', 'id'),
            'subject' => $find(Subject::class, $ids('subject_id'))->pluck('name', 'id'),
            'teacher' => $find(Teacher::class, $ids('teacher_id', 'homeroom_teacher_id'))->pluck('full_name', 'id'),
            'room' => $find(Room::class, $ids('room_id'))->pluck('name', 'id'),
            'period' => $find(Period::class, $ids('period_id'))->pluck('number', 'id'),
            'semester' => $find(Semester::class, $ids('semester_id', 'from_semester_id', 'to_semester_id'))
                ->with('academicYear')->get()
                ->mapWithKeys(fn (Semester $s) => [$s->id => 'Học kỳ '.$s->number.' ('.$s->academicYear?->name.')']),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @return array<string, string> nhãn => giá trị
     */
    public function lines(?array $details): array
    {
        $lines = [];
        foreach ($details ?? [] as $key => $value) {
            if ($value === null || in_array($key, self::HIDDEN, true)) {
                continue;
            }
            $lines[self::LABELS[$key] ?? $key] = $this->value($key, $value);
        }

        return $lines;
    }

    private function value(string $key, mixed $value): string
    {
        $lookup = match ($key) {
            'class_id' => 'class',
            'subject_id' => 'subject',
            'teacher_id', 'homeroom_teacher_id' => 'teacher',
            'room_id' => 'room',
            'period_id' => 'period',
            'semester_id', 'from_semester_id', 'to_semester_id' => 'semester',
            default => null,
        };
        if ($lookup !== null) {
            return (string) ($this->names[$lookup][$value] ?? 'Đã xóa (mã '.$value.')');
        }

        return match (true) {
            $key === 'day' && is_int($value) => TimetableAdminService::DAYS[$value] ?? (string) $value,
            $key === 'date' => Carbon::parse($value)->format('d/m/Y'),
            $key === 'was_locked_at' => Carbon::parse($value)->timezone(config('app.timezone'))->format('H:i d/m/Y'),
            $key === 'audience' => self::AUDIENCES[$value] ?? (string) $value,
            $key === 'role' => Role::tryFrom($value)?->label() ?? (string) $value,
            $key === 'what' => ['subject' => 'Môn học', 'subject_deleted' => 'Xóa môn học', 'period' => 'Tiết học', 'period_deleted' => 'Xóa tiết học', 'room' => 'Phòng học', 'room_deleted' => 'Xóa phòng học', 'preset' => 'Nạp bộ mẫu THPT'][$value] ?? (string) $value,
            $key === 'status' => StudentStatus::tryFrom((string) $value)?->label() ?? (string) $value,
            $key === 'enabled' => $value ? 'Bật' : 'Tắt',
            $key === 'assignments' => 'Đã cập nhật',
            is_array($value) => (string) count($value),
            default => (string) $value,
        };
    }
}
