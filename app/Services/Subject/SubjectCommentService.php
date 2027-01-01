<?php

namespace App\Services\Subject;

use App\Services\Announcements\FamilyNotice;
use App\Models\ActivityLog;
use App\Models\Semester;
use App\Models\Student;
use App\Models\SubjectComment;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Homeroom\HomeroomClassService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Nhận xét môn học của giáo viên bộ môn theo học kỳ (nhóm H4).
 *
 * - forAssignment: chỉ đọc, KHÔNG kiểm quyền (quyền do route can:view,assignment).
 * - save: lưu theo lô; nội dung trống thì xóa nhận xét cũ của em đó. Kiểm lại TeachingAssignmentPolicy::view,
 *   từ chối học kỳ đã khóa điểm, em ngoài lớp, nhận xét quá dài; ghi activity_logs trong cùng transaction.
 *   Lỗi nghiệp vụ là ValidationException khóa "comment" (lỗi thì không lưu gì).
 * Gợi ý của AI do SubjectCommentSuggestionService tạo, KHÔNG tự lưu: chỉ qua save() sau khi giáo viên duyệt.
 */
final class SubjectCommentService
{
    public const ACTION_SAVED = 'subject_comment_saved';

    public const MAX_LENGTH = 1000;

    private const SUBJECT_TYPE = 'teaching_assignment';

    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /**
     * @return list<array{student: Student, comment: SubjectComment|null}> theo thứ tự danh sách lớp
     */
    public function forAssignment(TeachingAssignment $assignment, Semester $semester): array
    {
        $assignment->loadMissing('schoolClass');
        $this->assertSameYear($assignment, $semester);

        $students = $this->students($assignment);
        $comments = SubjectComment::query()
            ->where('semester_id', $semester->id)
            ->where('subject_id', $assignment->subject_id)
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
    public function save(User $actor, TeachingAssignment $assignment, Semester $semester, array $items): int
    {
        $assignment->loadMissing('schoolClass');
        $this->assertSameYear($assignment, $semester);

        return DB::transaction(function () use ($actor, $assignment, $semester, $items): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('view', $assignment);

            if ($semester->isLocked()) {
                throw ValidationException::withMessages(['comment' => 'Học kỳ đã khóa điểm, không thể thay đổi nhận xét.']);
            }

            $class = $assignment->schoolClass;
            $ids = $this->ids($this->students($assignment));
            $toSave = [];
            $toDelete = [];

            foreach ($items as $key => $value) {
                $studentId = (int) $key;

                if (! in_array($studentId, $ids, true)) {
                    throw ValidationException::withMessages(['comment' => 'Có học sinh không thuộc lớp đang dạy.']);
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

            $before = SubjectComment::query()->where('semester_id', $semester->id)
                ->where('subject_id', $assignment->subject_id)->whereIn('student_id', $ids)->pluck('content', 'student_id');
            $changed = [
                ...array_keys(array_filter($toSave, fn (string $text, int $id): bool => $text !== ($before[$id] ?? null), ARRAY_FILTER_USE_BOTH)),
                ...array_filter($toDelete, fn (int $id): bool => isset($before[$id])),
            ];
            $subjectName = $assignment->loadMissing('subject')->subject->name;

            foreach (Student::query()->whereIn('id', $changed)->get() as $student) {
                FamilyNotice::send($student, $actor->id, $class->id, "Đã cập nhật nhận xét môn {$subjectName} học kỳ {$semester->number}",
                    "Giáo viên môn {$subjectName} vừa cập nhật nhận xét của em {$student->full_name}.");
            }

            foreach ($toSave as $studentId => $text) {
                SubjectComment::query()->updateOrCreate(
                    ['student_id' => $studentId, 'subject_id' => $assignment->subject_id, 'semester_id' => $semester->id],
                    ['school_id' => $class->school_id, 'content' => $text, 'written_by' => $actor->id],
                );
            }

            $deleted = $toDelete === [] ? 0 : SubjectComment::query()
                ->where('semester_id', $semester->id)
                ->where('subject_id', $assignment->subject_id)
                ->whereIn('student_id', $toDelete)
                ->delete();

            ActivityLog::query()->create([
                'school_id' => $class->school_id,
                'user_id' => $actor->id,
                'action' => self::ACTION_SAVED,
                'subject_type' => self::SUBJECT_TYPE,
                'subject_id' => $assignment->id,
                'details' => [
                    'semester_number' => $semester->number,
                    'subject_id' => $assignment->subject_id,
                    'saved' => count($toSave),
                    'deleted' => $deleted,
                ],
            ]);

            return count($toSave);
        });
    }

    private function assertSameYear(TeachingAssignment $assignment, Semester $semester): void
    {
        if ((int) $semester->academic_year_id !== (int) $assignment->schoolClass->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }
    }

    private function students(TeachingAssignment $assignment): iterable
    {
        return ($this->homeroom ?? new HomeroomClassService())->studentsOf($assignment->schoolClass);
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
