<?php

namespace App\Services\Attendance;

use App\Enums\AnnouncementType;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\PeriodAttendance;
use App\Enums\LeaveStatus;
use App\Enums\Role;
use App\Models\ClassStudent;
use App\Models\LeaveRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT ghi đơn xin nghỉ: phụ huynh gửi và rút, giáo viên chủ nhiệm duyệt.
 * Duyệt đơn KHÔNG tự ghi điểm danh; trang điểm danh chỉ chọn sẵn "Vắng có phép" để giáo viên bấm lưu.
 */
final class LeaveRequestService
{
    public function __construct(private readonly AnnouncementService $announcements) {}

    public function submit(User $actor, Student $student, CarbonInterface $from, CarbonInterface $to, string $reason): LeaveRequest
    {
        $this->assertGuardian($actor, $student);

        $reason = trim($reason);
        $earliest = today()->subDays((int) config('attendance.leave_back_days'));
        $maxDays = (int) config('attendance.leave_max_days');

        if ($reason === '') {
            $this->fail('reason', 'Hãy ghi lý do xin nghỉ.');
        }
        if ($from->lt($earliest)) {
            $this->fail('from_date', 'Chỉ xin nghỉ được từ ngày '.$earliest->format('d/m/Y').' trở đi.');
        }
        if ($to->lt($from)) {
            $this->fail('to_date', 'Ngày kết thúc phải từ ngày bắt đầu trở đi.');
        }
        if ((int) $from->diffInDays($to) >= $maxDays) {
            $this->fail('to_date', "Mỗi đơn tối đa {$maxDays} ngày.");
        }

        $class = $this->currentClass($student);
        if ($class === null) {
            $this->fail('from_date', 'Học sinh chưa được xếp lớp trong năm học này.');
        }

        $leave = DB::transaction(function () use ($actor, $student, $class, $from, $to, $reason): LeaveRequest {
            // Khóa hồ sơ học sinh để hai lần gửi cùng lúc không tạo hai đơn trùng ngày.
            Student::query()->whereKey($student->id)->lockForUpdate()->first();

            $overlap = LeaveRequest::query()
                ->where('student_id', $student->id)
                ->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value])
                ->whereDate('from_date', '<=', $to->toDateString())
                ->whereDate('to_date', '>=', $from->toDateString())
                ->exists();

            if ($overlap) {
                $this->fail('from_date', 'Đã có đơn đang chờ hoặc đã duyệt trùng ngày này.');
            }

            return LeaveRequest::create([
                'school_id' => $student->school_id,
                'class_id' => $class->id,
                'student_id' => $student->id,
                'from_date' => $from->toDateString(),
                'to_date' => $to->toDateString(),
                'reason' => $reason,
                'status' => LeaveStatus::Pending,
                'requested_by' => $actor->id,
            ]);
        });

        $teacherUserId = Teacher::query()->whereKey($class->homeroom_teacher_id)->value('user_id');
        if ($teacherUserId !== null) {
            $this->announcements->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Đơn xin nghỉ mới, lớp {$class->name}",
                "Phụ huynh em {$student->full_name} xin nghỉ {$leave->period()}. Mời thầy cô vào mục Đơn xin nghỉ để duyệt.",
                $class->id,
                [(int) $teacherUserId],
            );
        }

        $this->notifyStudent($actor, $student, $class, 'Đơn xin nghỉ: đã gửi', "Phụ huynh đã gửi đơn xin nghỉ {$leave->period()}, đang chờ giáo viên duyệt.");

        return $leave;
    }

    public function cancel(User $actor, Student $student, LeaveRequest $leave): void
    {
        $this->assertGuardian($actor, $student);

        if ((int) $leave->student_id !== (int) $student->id) {
            throw new AuthorizationException('Đơn không thuộc học sinh này.');
        }

        $this->changeFromPending($leave, ['status' => LeaveStatus::Cancelled]);

        $class = $leave->schoolClass;
        $teacherUserId = Teacher::query()->whereKey($class->homeroom_teacher_id)->value('user_id');
        if ($teacherUserId !== null) {
            $this->announcements->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Đơn xin nghỉ đã rút, lớp {$class->name}",
                "Phụ huynh em {$student->full_name} đã rút đơn xin nghỉ {$leave->period()}.",
                $class->id,
                [(int) $teacherUserId],
            );
        }
        $this->notifyStudent($actor, $student, $class, 'Đơn xin nghỉ: đã rút', "Phụ huynh đã rút đơn xin nghỉ {$leave->period()}.");
    }

    private function notifyStudent(User $actor, Student $student, SchoolClass $class, string $title, string $body): void
    {
        if ($student->user_id !== null) {
            $this->announcements->createForUsers($class->school_id, $actor->id, AnnouncementType::General, $title, $body, $class->id, [(int) $student->user_id], $student->id);
        }
    }

    public function decide(User $actor, LeaveRequest $leave, bool $approve, ?string $note = null): void
    {
        $class = $leave->schoolClass;
        Gate::forUser($actor)->authorize('manageHomeroom', $class);

        $note = trim((string) $note);
        $status = $approve ? LeaveStatus::Approved : LeaveStatus::Rejected;

        $this->changeFromPending($leave, [
            'status' => $status,
            'decided_by' => $actor->id,
            'decided_at' => now(),
            'decision_note' => $note === '' ? null : $note,
        ]);

        if ($approve) {
            $this->excuseRecorded($leave);
        }

        // Báo cả phụ huynh (người gửi đơn) và học sinh.
        $family = array_values(array_filter([$leave->student->parent_user_id, $leave->student->user_id]));
        if ($family !== []) {
            $this->announcements->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                'Đơn xin nghỉ: '.mb_strtolower($status->label()),
                "Đơn xin nghỉ {$leave->period()} của em {$leave->student->full_name}: ".mb_strtolower($status->label()).'.'
                    .($note === '' ? '' : " Lời nhắn của giáo viên: {$note}"),
                $class->id,
                array_map('intval', $family),
                $leave->student_id,
            );
        }
    }

    /** Ngày đã điểm danh "không phép" trước khi duyệt: chuyển thành "có phép" và rút thông báo vắng. */
    private function excuseRecorded(LeaveRequest $leave): void
    {
        $dates = [];

        foreach ([Attendance::class, PeriodAttendance::class] as $model) {
            $query = $model::query()
                ->where('student_id', $leave->student_id)
                ->where('status', AttendanceStatus::Unexcused->value)
                ->whereDate('attendance_date', '>=', $leave->from_date)
                ->whereDate('attendance_date', '<=', $leave->to_date);

            foreach ((clone $query)->get() as $row) {
                $dates[$row->attendance_date->toDateString()] = $row->attendance_date;
            }

            $query->update(['status' => AttendanceStatus::Excused->value]);
        }

        foreach ($dates as $date) {
            (new AbsenceNotifier())->retract([(int) $leave->student_id], $date);
        }
    }

    /**
     * Học sinh đổi lớp: đơn đang chờ, và đơn đã duyệt còn hiệu lực, đi theo sang lớp mới.
     * Có đơn đang chờ thì báo cho chủ nhiệm lớp mới.
     *
     * @param list<int> $studentIds
     */
    public function moveToClass(User $actor, array $studentIds, SchoolClass $class): void
    {
        $open = LeaveRequest::query()
            ->whereIn('student_id', $studentIds)
            ->where('school_id', $class->school_id)
            ->where('class_id', '!=', $class->id)
            ->where(fn ($q) => $q->where('status', LeaveStatus::Pending->value)
                ->orWhere(fn ($w) => $w->where('status', LeaveStatus::Approved->value)->whereDate('to_date', '>=', today())));
        $pending = (clone $open)->where('status', LeaveStatus::Pending->value)->count();
        $open->update(['class_id' => $class->id]);

        $this->notifyPending($actor, $class, $pending);
    }

    /** Báo chủ nhiệm (mới) còn đơn xin nghỉ chờ duyệt. */
    public function notifyPending(User $actor, SchoolClass $class, int $pending): void
    {
        $teacherUserId = Teacher::query()->whereKey($class->homeroom_teacher_id)->value('user_id');
        if ($pending > 0 && $teacherUserId !== null) {
            $this->announcements->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Đơn xin nghỉ chờ duyệt, lớp {$class->name}",
                "Lớp {$class->name} đang có {$pending} đơn xin nghỉ chờ duyệt. Mời thầy cô vào mục Đơn xin nghỉ.",
                $class->id,
                [(int) $teacherUserId],
            );
        }
    }

    /** @param array<string, mixed> $values */
    private function changeFromPending(LeaveRequest $leave, array $values): void
    {
        DB::transaction(function () use ($leave, $values): void {
            $fresh = LeaveRequest::query()->whereKey($leave->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== LeaveStatus::Pending) {
                $this->fail('leave', 'Đơn này đã được xử lý.');
            }

            $fresh->update($values);
        });
    }

    private function assertGuardian(User $actor, Student $student): void
    {
        if ($actor->role !== Role::Guardian || (int) $student->parent_user_id !== (int) $actor->id) {
            throw new AuthorizationException('Chỉ phụ huynh của học sinh được gửi hoặc rút đơn.');
        }
    }

    private function currentClass(Student $student): ?SchoolClass
    {
        return ClassStudent::query()
            ->where('student_id', $student->id)
            ->whereNull('left_at')
            ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
            ->with('schoolClass')
            ->first()?->schoolClass;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
