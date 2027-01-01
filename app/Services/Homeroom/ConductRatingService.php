<?php

namespace App\Services\Homeroom;

use App\Enums\AnnouncementType;
use App\Enums\ConductLevel;
use App\Models\ActivityLog;
use App\Models\ConductRating;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use App\Services\Announcements\ClassRecipients;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Đánh giá rèn luyện cuối học kỳ của lớp chủ nhiệm (nhóm E).
 *
 * - save: lưu theo lô cả lớp; mức để trống thì xóa đánh giá cũ của em đó.
 * - publish / unpublish: "chốt" và "bỏ chốt" (học sinh, phụ huynh chỉ thấy khi đã chốt). Chốt cần đủ cả lớp.
 * - forClass / yearLevels: chỉ đọc, KHÔNG kiểm quyền (quyền do route can:manageHomeroom).
 *
 * save, publish, unpublish kiểm lại SchoolClassPolicy::manageHomeroom, từ chối học kỳ đã khóa điểm
 * (SemesterLockService), từ chối khi đang chốt (save) và ghi activity_logs trong cùng transaction.
 * Khóa dòng học kỳ trước khi đổi để không đua với việc khóa điểm.
 */
final class ConductRatingService
{
    public const ACTION_SAVED = 'conduct_saved';

    public const ACTION_PUBLISHED = 'conduct_published';

    public const ACTION_UNPUBLISHED = 'conduct_unpublished';

    private const SUBJECT_TYPE = 'class';

    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /**
     * @return list<array{student: Student, rating: ConductRating|null}> theo thứ tự danh sách lớp
     */
    public function forClass(SchoolClass $class, Semester $semester): array
    {
        $this->assertSameYear($class, $semester);

        $students = $this->students($class);
        $ratings = ConductRating::query()
            ->where('semester_id', $semester->id)
            ->whereIn('student_id', $this->ids($students))
            ->get()
            ->keyBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $rows[] = ['student' => $student, 'rating' => $ratings->get($student->id)];
        }

        return $rows;
    }

    /**
     * Kết quả cả năm của từng em có đủ đánh giá hai học kỳ (số 1 và số 2) của năm học của lớp.
     *
     * @param iterable<Semester> $semesters
     * @return array<int, ConductLevel|null> theo student_id; null nếu thiếu một trong hai kỳ
     */
    public function yearLevels(SchoolClass $class, iterable $semesters): array
    {
        $first = null;
        $second = null;
        foreach ($semesters as $semester) {
            $this->assertSameYear($class, $semester);
            if ((int) $semester->number === 1) {
                $first = $semester;
            } elseif ((int) $semester->number === 2) {
                $second = $semester;
            }
        }

        $ids = $this->ids($this->students($class));
        $result = array_fill_keys($ids, null);

        if ($first === null || $second === null || $ids === []) {
            return $result;
        }

        $ratings = ConductRating::query()
            ->whereIn('semester_id', [$first->id, $second->id])
            ->whereIn('student_id', $ids)
            ->get()
            ->groupBy('student_id');

        foreach ($ratings as $studentId => $list) {
            $one = $list->firstWhere('semester_id', $first->id);
            $two = $list->firstWhere('semester_id', $second->id);

            if ($one !== null && $two !== null) {
                $result[$studentId] = ConductLevel::forYear($one->level, $two->level);
            }
        }

        return $result;
    }

    /**
     * Lưu theo lô. $items: [student_id => ['level' => 'tot'|'kha'|'dat'|'chua_dat'|'', 'note' => ?string]].
     * Ném AuthorizationException nếu không phải GVCN của lớp; ValidationException nếu học kỳ đã khóa,
     * đang chốt, em không thuộc lớp, mức sai hoặc ghi chú quá 255 ký tự (lỗi thì không lưu gì).
     *
     * @param array<int|string, array{level?: mixed, note?: mixed}> $items
     * @return int số em được lưu (không tính số bản ghi bị xóa)
     */
    public function save(User $actor, SchoolClass $class, Semester $semester, array $items): int
    {
        $this->assertSameYear($class, $semester);

        return DB::transaction(function () use ($actor, $class, $semester, $items): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('manageHomeroom', $class);
            $this->assertEditable($semester);

            $ids = $this->ids($this->students($class));
            $existing = ConductRating::query()
                ->where('semester_id', $semester->id)
                ->whereIn('student_id', $ids)
                ->get()
                ->keyBy('student_id');

            if ($existing->contains(fn (ConductRating $rating): bool => $rating->isPublished())) {
                throw ValidationException::withMessages(['conduct' => 'Đánh giá đang được chốt, hãy bỏ chốt trước khi sửa.']);
            }

            $toSave = [];
            $toDelete = [];

            foreach ($items as $key => $item) {
                $studentId = (int) $key;

                if (! in_array($studentId, $ids, true)) {
                    throw ValidationException::withMessages(['conduct' => 'Có học sinh không thuộc lớp chủ nhiệm.']);
                }

                $raw = is_string($item['level'] ?? null) ? trim($item['level']) : '';
                $note = is_string($item['note'] ?? null) ? trim($item['note']) : '';

                if (mb_strlen($note) > 255) {
                    throw ValidationException::withMessages(['conduct' => 'Ghi chú tối đa 255 ký tự.']);
                }

                if ($raw === '') {
                    $toDelete[] = $studentId;

                    continue;
                }

                $level = ConductLevel::tryFrom($raw);
                if ($level === null) {
                    throw ValidationException::withMessages(['conduct' => 'Mức rèn luyện không hợp lệ.']);
                }

                $toSave[$studentId] = [$level, $note === '' ? null : $note];
            }

            foreach ($toSave as $studentId => [$level, $note]) {
                ConductRating::query()->updateOrCreate(
                    ['student_id' => $studentId, 'semester_id' => $semester->id],
                    ['school_id' => $class->school_id, 'level' => $level, 'note' => $note, 'rated_by' => $actor->id],
                );
            }

            $deleted = $toDelete === [] ? 0 : ConductRating::query()
                ->where('semester_id', $semester->id)
                ->whereIn('student_id', $toDelete)
                ->delete();

            $this->log($actor, $class, $semester, self::ACTION_SAVED, ['saved' => count($toSave), 'deleted' => $deleted]);

            return count($toSave);
        });
    }

    /**
     * Chốt đánh giá của cả lớp (cần đủ mọi học sinh đã có mức). Trả số em được chốt.
     */
    public function publish(User $actor, SchoolClass $class, Semester $semester): int
    {
        $this->assertSameYear($class, $semester);

        return DB::transaction(function () use ($actor, $class, $semester): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('manageHomeroom', $class);
            $this->assertEditable($semester);

            $ids = $this->ids($this->students($class));

            if ($ids === []) {
                throw ValidationException::withMessages(['conduct' => 'Lớp chưa có học sinh.']);
            }

            $ratings = ConductRating::query()
                ->where('semester_id', $semester->id)
                ->whereIn('student_id', $ids)
                ->get();

            $missing = count($ids) - $ratings->count();
            if ($missing > 0) {
                throw ValidationException::withMessages(['conduct' => "Còn {$missing} học sinh chưa được đánh giá."]);
            }

            $pending = $ratings->filter(fn (ConductRating $rating): bool => ! $rating->isPublished());
            if ($pending->isEmpty()) {
                throw ValidationException::withMessages(['conduct' => 'Đánh giá của lớp đã được chốt.']);
            }

            ConductRating::query()
                ->whereIn('id', $pending->pluck('id')->all())
                ->update(['published_at' => now()]);

            $this->log($actor, $class, $semester, self::ACTION_PUBLISHED, ['count' => $pending->count()]);

            app(AnnouncementService::class)->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Đã công bố rèn luyện và nhận xét học kỳ {$semester->number}",
                "Lớp {$class->name}: xem xếp loại rèn luyện và nhận xét trong mục Kết quả & nhận xét.",
                $class->id,
                ClassRecipients::ids($class->id),
            );

            return $pending->count();
        });
    }

    /** Bỏ chốt đánh giá của cả lớp để sửa lại. Trả số em được bỏ chốt. */
    public function unpublish(User $actor, SchoolClass $class, Semester $semester): int
    {
        $this->assertSameYear($class, $semester);

        return DB::transaction(function () use ($actor, $class, $semester): int {
            $semester = Semester::query()->lockForUpdate()->findOrFail($semester->id);

            Gate::forUser($actor)->authorize('manageHomeroom', $class);
            $this->assertEditable($semester);

            $count = ConductRating::query()
                ->where('semester_id', $semester->id)
                ->whereIn('student_id', $this->ids($this->students($class)))
                ->whereNotNull('published_at')
                ->update(['published_at' => null]);

            if ($count === 0) {
                throw ValidationException::withMessages(['conduct' => 'Đánh giá của lớp chưa được chốt.']);
            }

            $this->log($actor, $class, $semester, self::ACTION_UNPUBLISHED, ['count' => $count]);

            app(AnnouncementService::class)->createForUsers(
                $class->school_id,
                $actor->id,
                AnnouncementType::General,
                "Đã thu hồi rèn luyện và nhận xét học kỳ {$semester->number}",
                "Lớp {$class->name}: giáo viên chủ nhiệm đang xem lại, kết quả sẽ hiện lại khi được công bố.",
                $class->id,
                ClassRecipients::ids($class->id),
            );

            return $count;
        });
    }

    private function assertSameYear(SchoolClass $class, Semester $semester): void
    {
        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }
    }

    private function assertEditable(Semester $semester): void
    {
        if ($semester->isLocked()) {
            throw ValidationException::withMessages(['conduct' => 'Học kỳ đã khóa điểm, không thể thay đổi đánh giá rèn luyện.']);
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

    /** @param array<string, mixed> $details */
    private function log(User $actor, SchoolClass $class, Semester $semester, string $action, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $class->school_id,
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => self::SUBJECT_TYPE,
            'subject_id' => $class->id,
            'details' => ['semester_number' => $semester->number] + $details,
        ]);
    }
}
