<?php

namespace App\Services\Homeroom;

use App\Models\ConductRating;
use App\Services\Announcements\FamilyNotice;
use App\Models\ActivityLog;
use App\Models\HomeroomComment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Nhận xét học bạ chung của lớp chủ nhiệm theo học kỳ (nhóm G1).
 *
 * - forClass: chỉ đọc, KHÔNG kiểm quyền (quyền do route can:manageHomeroom,schoolClass).
 * - save: lưu theo lô; nội dung trống thì xóa nhận xét cũ của em đó. Kiểm lại SchoolClassPolicy::manageHomeroom,
 *   từ chối học kỳ đã khóa điểm, em ngoài lớp, nhận xét quá dài; ghi activity_logs trong cùng transaction.
 *   Lỗi nghiệp vụ là ValidationException khóa "comment" (lỗi thì không lưu gì).
 * Gợi ý của AI do CommentSuggestionService tạo, KHÔNG tự lưu: chỉ qua save() sau khi GVCN duyệt.
 */
final class HomeroomCommentService
{
    public const ACTION_SAVED = 'homeroom_comment_saved';

    public const MAX_LENGTH = 1000;

    private const SUBJECT_TYPE = 'class';

    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /**
     * @return list<array{student: Student, comment: HomeroomComment|null}> theo thứ tự danh sách lớp
     */
    public function forClass(SchoolClass $class, Semester $semester): array
    {
        $this->assertSameYear($class, $semester);

        $students = $this->students($class);
        $comments = HomeroomComment::query()
            ->where('semester_id', $semester->id)
            ->whereIn('student_id', $this->ids($students))
            ->get()
            ->keyBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $rows[] = ['student' => $student, 'comment' => $comments->get($student->id)];
        }

        return $rows;
    }

    /**
     * @param array<int|string, mixed> $items [student_id => nội dung nhận xét (chuỗi, trống là xóa)]
     * @return int số em được lưu (không tính số nhận xét bị xóa)
     */
    public function save(User $actor, SchoolClass $class, Semester $semester, array $items): int
    {
        $this->assertSameYear($class, $semester);

        return DB::transaction(function () use ($actor, $class, $semester, $items): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('manageHomeroom', $class);

            if ($semester->isLocked()) {
                throw ValidationException::withMessages(['comment' => 'Học kỳ đã khóa điểm, không thể thay đổi nhận xét.']);
            }

            $ids = $this->ids($this->students($class));
            $toSave = [];
            $toDelete = [];

            foreach ($items as $key => $value) {
                $studentId = (int) $key;

                if (! in_array($studentId, $ids, true)) {
                    throw ValidationException::withMessages(['comment' => 'Có học sinh không thuộc lớp chủ nhiệm.']);
                }

                $text = is_string($value) ? trim($value) : '';

                if (mb_strlen($text) > self::MAX_LENGTH) {
                    throw ValidationException::withMessages(['comment' => 'Mỗi nhận xét tối đa '.self::MAX_LENGTH.' ký tự.']);
                }

                if ($text === '') {
                    $toDelete[] = $studentId;
                } else {
                    $toSave[$studentId] = $text;
                }
            }

            // Gia đình chỉ thấy nhận xét của em đã chốt: nội dung các em đó đổi thì báo lại.
            $published = ConductRating::query()->where('semester_id', $semester->id)->whereNotNull('published_at')
                ->whereIn('student_id', $ids)->pluck('student_id')->map(fn ($id): int => (int) $id)->all();
            $before = HomeroomComment::query()->where('semester_id', $semester->id)
                ->whereIn('student_id', $published)->pluck('content', 'student_id');
            $changed = array_filter($published, fn (int $id): bool => (isset($toSave[$id]) && $toSave[$id] !== ($before[$id] ?? null))
                || (in_array($id, $toDelete, true) && isset($before[$id])));

            foreach (Student::query()->whereIn('id', $changed)->get() as $student) {
                FamilyNotice::send($student, $actor->id, $class->id, "Đã cập nhật nhận xét học kỳ {$semester->number}",
                    "Giáo viên chủ nhiệm vừa cập nhật nhận xét của em {$student->full_name}. Mời xem trong mục Kết quả & nhận xét.");
            }

            foreach ($toSave as $studentId => $text) {
                HomeroomComment::query()->updateOrCreate(
                    ['student_id' => $studentId, 'semester_id' => $semester->id],
                    ['school_id' => $class->school_id, 'content' => $text, 'written_by' => $actor->id],
                );
            }

            $deleted = $toDelete === [] ? 0 : HomeroomComment::query()
                ->where('semester_id', $semester->id)
                ->whereIn('student_id', $toDelete)
                ->delete();

            ActivityLog::query()->create([
                'school_id' => $class->school_id,
                'user_id' => $actor->id,
                'action' => self::ACTION_SAVED,
                'subject_type' => self::SUBJECT_TYPE,
                'subject_id' => $class->id,
                'details' => ['semester_number' => $semester->number, 'saved' => count($toSave), 'deleted' => $deleted],
            ]);

            return count($toSave);
        });
    }

    private function assertSameYear(SchoolClass $class, Semester $semester): void
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }
    }

    private function students(SchoolClass $class): iterable
    {
        return ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
    }

    /**
     * @param iterable<Student> $students
     * @return list<int>
     */
    private function ids(iterable $students): array
    {
        $ids = [];
        foreach ($students as $student) {
            $ids[] = (int) $student->id;
        }

        return $ids;
    }
}
