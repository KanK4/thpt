<?php

namespace App\Http\Controllers\Admin;

use App\Services\Announcements\ClassRecipients;
use App\Services\Announcements\AnnouncementService;
use App\Models\Period;
use App\Enums\AnnouncementType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\Semester;
use App\Models\Teacher;
use App\Models\TimetableChange;
use App\Models\TimetableEntry;
use App\Models\SchoolClass;
use Illuminate\Support\Carbon;

class TimetableChangeController extends Controller
{
    public function index(Request $request)
    {
        $school = $request->user()->school_id;
        $date = Carbon::parse($request->validate(['ngay' => 'nullable|date'])['ngay'] ?? today());
        $classId = (int) $request->query('lop');

        return view('admin.timetable-changes', [
            'date' => $date, 'classId' => $classId,
            'classes' => SchoolClass::query()->where('school_id', $school)->whereHas('academicYear', fn ($q) => $q->where('is_current', true))->orderBy('name')->get(),
            'entries' => $this->entries($school, $date)->where('class_id', $classId)->with(['period', 'subject', 'teacher'])->get()->sortBy('period.number'),
            'teachers' => Teacher::query()->where('school_id', $school)->whereDoesntHave('user', fn ($u) => $u->where('is_active', false))->orderBy('full_name')->get(),
            'rooms' => Room::query()->where('school_id', $school)->orderBy('name')->get(),
            'changes' => TimetableChange::query()->where('school_id', $school)->whereDate('change_date', '>=', today())
                ->with(['entry.schoolClass', 'entry.period', 'entry.subject', 'newTeacher', 'newRoom'])->orderBy('change_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $school = $request->user()->school_id;
        $data = $request->validate([
            'date' => 'required|date|after_or_equal:today', 'entry' => 'required|integer',
            'type' => 'required|in:cancelled,substitute,room_changed',
            'teacher' => 'nullable|required_if:type,substitute|integer',
            'room' => 'nullable|required_if:type,room_changed|integer', 'note' => 'nullable|string|max:255',
        ], ['required' => 'Hãy điền đủ thông tin.', 'required_if' => 'Hãy chọn giáo viên hoặc phòng mới.', 'after_or_equal' => 'Không sửa lịch của ngày đã qua.']);
        $date = Carbon::parse($data['date']);
        $entry = $this->entries($school, $date)->findOrFail($data['entry']);
        $teacher = $data['type'] === 'substitute' ? Teacher::query()->where('school_id', $school)->findOrFail($data['teacher'])->id : null;
        if ($teacher && Teacher::query()->whereKey($teacher)->whereHas('user', fn ($u) => $u->where('is_active', false))->exists()) {
            throw ValidationException::withMessages(['teacher' => 'Tài khoản giáo viên này đang bị tạm khóa.']);
        }
        $room = $data['type'] === 'room_changed' ? Room::query()->where('school_id', $school)->findOrFail($data['room'])->id : null;

        // Kiểm tra trùng: giáo viên hoặc phòng đã bận ở cùng tiết trong ngày đó
        $same = $this->entries($school, $date)->where('period_id', $entry->period_id)->whereKeyNot($entry->id)->with(['changes' => fn ($q) => $q->whereDate('change_date', $date)])->get();
        foreach ($same as $other) {
            $change = $other->getRelation('changes')->first();
            if ($change?->type->value === 'cancelled') {
                continue;
            }
            if ($teacher && ($change?->new_teacher_id ?? $other->teacher_id) === $teacher) {
                throw ValidationException::withMessages(['teacher' => 'Giáo viên này đang dạy lớp khác ở tiết đó.']);
            }
            if ($room && ($change?->new_room_id ?? $other->room_id) === $room) {
                throw ValidationException::withMessages(['room' => 'Phòng này đã có lớp ở tiết đó.']);
            }
        }

        $item = TimetableChange::query()->where('timetable_entry_id', $entry->id)->whereDate('change_date', $date)->first() ?? new TimetableChange;
        $item->fill(['school_id' => $school, 'timetable_entry_id' => $entry->id, 'change_date' => $date->toDateString(),
            'type' => $data['type'], 'new_teacher_id' => $teacher, 'new_room_id' => $room,
            'note' => $data['note'] ?? null, 'created_by' => $request->user()->id])->save();
        $this->log($request, ActivityAction::TimetableSlotSet, 'timetable_change', $item->id, ['date' => $data['date'], 'type' => $data['type']]);

        $label = ['cancelled' => 'nghỉ tiết', 'substitute' => 'có giáo viên dạy thay', 'room_changed' => 'đổi phòng'][$data['type']];
        if ($room) {
            $name = Room::label((string) Room::query()->whereKey($room)->value('name'));
            $label .= ', học tại '.mb_strtolower(mb_substr($name, 0, 1)).mb_substr($name, 1);
        }
        $this->notify($request, $entry, $date, $label.($data['note'] ?? null ? '. '.$data['note'] : ''), $teacher);

        return redirect()->route('admin.changes.index', ['ngay' => $data['date'], 'lop' => $entry->class_id])->with('status', 'Đã lưu thay đổi lịch.');
    }

    public function destroy(Request $request, int $change)
    {
        $item = TimetableChange::query()->where('school_id', $request->user()->school_id)->findOrFail($change);
        $entry = TimetableEntry::query()->find($item->timetable_entry_id);
        $date = Carbon::parse($item->change_date);
        $substitute = $item->new_teacher_id;
        $item->delete();
        if ($entry && $date->gte(today())) {
            $this->notify($request, $entry, $date, 'học lại theo thời khóa biểu (đã hủy thay đổi)', $substitute);
        }
        $this->log($request, ActivityAction::TimetableSlotCleared, 'timetable_change', $change, []);

        return back()->with('status', 'Đã hủy thay đổi.');
    }

    /** Báo học sinh, phụ huynh của lớp, giáo viên của tiết và giáo viên dạy thay. */
    private function notify(Request $request, TimetableEntry $entry, Carbon $date, string $what, ?int $substitute): void
    {
        $teachers = Teacher::query()->whereIn('id', array_filter([$entry->teacher_id, $substitute]))
            ->whereNotNull('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
        $class = SchoolClass::query()->findOrFail($entry->class_id);
        $period = Period::query()->find($entry->period_id);

        app(AnnouncementService::class)->createForUsers(
            $request->user()->school_id,
            $request->user()->id,
            AnnouncementType::Timetable,
            'Đổi lịch học ngày '.$date->format('d/m'),
            "Lớp {$class->name}, tiết {$period?->number} ngày {$date->format('d/m/Y')}: {$what}.",
            $class->id,
            array_values(array_unique([...ClassRecipients::ids($class->id), ...$teachers])),
        );
    }

    private function entries(int $school, Carbon $date)
    {
        $semester = Semester::query()->where('school_id', $school)->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->first();

        return TimetableEntry::query()->where('semester_id', $semester?->id ?? 0)->where('day_of_week', $date->dayOfWeekIso);
    }

    private function log(Request $r, ActivityAction $a, string $type, int $id, array $d): void
    {
        ActivityLog::query()->create(['school_id' => $r->user()->school_id, 'user_id' => $r->user()->id,
            'action' => $a->value, 'subject_type' => $type, 'subject_id' => $id, 'ip_address' => $r->ip(), 'details' => $d]);
    }
}
