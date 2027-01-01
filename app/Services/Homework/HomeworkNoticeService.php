<?php

namespace App\Services\Homework;

use App\Enums\AnnouncementType;
use App\Enums\HomeworkKind;
use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\Period;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Giáo viên báo lịch bài tập và kiểm tra cho lớp. Tạo thì gửi thông báo cho học sinh và phụ huynh của lớp;
 * sửa và xóa chỉ chính giáo viên đã tạo (HomeworkPolicy); lịch chưa qua ngày thì báo lại cho gia đình.
 */
final class HomeworkNoticeService
{
    public const CONTENT_MAX = 200;

    public const NOTE_MAX = 1000;

    public function __construct(private ?AnnouncementService $announcements = null)
    {
        $this->announcements ??= new AnnouncementService();
    }

    public function create(
        User $actor,
        TeachingAssignment $assignment,
        HomeworkKind $kind,
        string $content,
        CarbonInterface $date,
        ?int $periodNumber,
        ?string $note,
    ): Homework {
        Gate::forUser($actor)->authorize('create', [Homework::class, $assignment]);

        [$content, $note] = $this->clean($content, $note);
        $due = $date->copy()->startOfDay();

        if ($due->lt(today())) {
            throw ValidationException::withMessages(['date' => 'Ngày báo lịch không được ở quá khứ.']);
        }

        $periodId = $this->periodId($assignment->school_id, $periodNumber);
        $teacherId = Teacher::query()->where('user_id', $actor->id)->value('id');

        return DB::transaction(function () use ($actor, $assignment, $kind, $content, $due, $periodId, $note, $teacherId): Homework {
            $homework = Homework::create([
                'school_id' => $assignment->school_id,
                'class_id' => $assignment->class_id,
                'subject_id' => $assignment->subject_id,
                'teacher_id' => $teacherId,
                'kind' => $kind,
                'period_id' => $periodId,
                'title' => $content,
                'description' => $note,
                'due_at' => $due,
            ]);

            $homework->load(['schoolClass', 'subject']);

            $this->announcements->createForUsers(
                $assignment->school_id,
                $actor->id,
                AnnouncementType::Homework,
                'Báo lịch: '.mb_strtolower($kind->label()).' môn '.$homework->subject->name,
                $kind->label().' môn '.$homework->subject->name.' ngày '.$due->format('d/m/Y').': '.$content,
                $assignment->class_id,
                $this->recipientIds($homework),
            );

            return $homework;
        });
    }

    public function update(
        User $actor,
        Homework $homework,
        HomeworkKind $kind,
        string $content,
        CarbonInterface $date,
        ?int $periodNumber,
        ?string $note,
    ): Homework {
        Gate::forUser($actor)->authorize('update', $homework);

        [$content, $note] = $this->clean($content, $note);

        $oldDue = $homework->due_at->copy();

        $homework->update([
            'kind' => $kind,
            'period_id' => $this->periodId($homework->school_id, $periodNumber),
            'title' => $content,
            'description' => $note,
            'due_at' => $date->copy()->startOfDay(),
        ]);

        if ($homework->wasChanged() && ($oldDue->gte(today()) || $homework->due_at->gte(today()))) {
            $this->announceChange($actor, $homework, 'Đổi lịch', 'ngày '.$homework->due_at->format('d/m/Y').': '.$homework->title
                .($oldDue->isSameDay($homework->due_at) ? '' : ' (trước đó là ngày '.$oldDue->format('d/m/Y').')'));
        }

        return $homework;
    }

    public function delete(User $actor, Homework $homework): void
    {
        Gate::forUser($actor)->authorize('delete', $homework);

        DB::transaction(function () use ($actor, $homework): void {
            if ($homework->due_at->gte(today())) {
                $this->announceChange($actor, $homework, 'Hủy lịch', 'ngày '.$homework->due_at->format('d/m/Y').' đã hủy: '.$homework->title);
            }

            $homework->delete();
        });
    }

    private function announceChange(User $actor, Homework $homework, string $prefix, string $detail): void
    {
        $homework->loadMissing('subject');
        $kind = $homework->kind->label();

        $this->announcements->createForUsers(
            $homework->school_id,
            $actor->id,
            AnnouncementType::Homework,
            $prefix.': '.mb_strtolower($kind).' môn '.$homework->subject->name,
            $kind.' môn '.$homework->subject->name.' '.$detail,
            $homework->class_id,
            $this->recipientIds($homework),
        );
    }

    /** @return array{0: string, 1: ?string} */
    private function clean(string $content, ?string $note): array
    {
        $content = trim($content);
        $note = $note === null ? null : trim($note);
        $note = $note === '' ? null : $note;

        if ($content === '' || mb_strlen($content) > self::CONTENT_MAX) {
            throw ValidationException::withMessages(['content' => 'Nội dung phải từ 1 đến '.self::CONTENT_MAX.' ký tự.']);
        }

        if ($note !== null && mb_strlen($note) > self::NOTE_MAX) {
            throw ValidationException::withMessages(['note' => 'Ghi chú tối đa '.self::NOTE_MAX.' ký tự.']);
        }

        return [$content, $note];
    }

    private function periodId(int $schoolId, ?int $number): ?int
    {
        if ($number === null) {
            return null;
        }

        $id = Period::query()->where('school_id', $schoolId)->where('number', $number)->value('id');

        if ($id === null) {
            throw ValidationException::withMessages(['period' => 'Tiết '.$number.' không có trong trường.']);
        }

        return $id;
    }

    /** @return list<int> tài khoản học sinh và phụ huynh của học sinh đang học lớp này */
    private function recipientIds(Homework $homework): array
    {
        $studentIds = ClassStudent::query()
            ->where('class_id', $homework->class_id)
            ->whereNull('left_at')
            ->pluck('student_id');

        $ids = [];

        foreach (Student::query()->whereIn('id', $studentIds)->get(['user_id', 'parent_user_id']) as $student) {
            foreach ([$student->user_id, $student->parent_user_id] as $userId) {
                if ($userId !== null) {
                    $ids[] = (int) $userId;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}