<?php

namespace App\Services\Scores;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\ScoreAuditLog;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectLevel;
use App\Models\User;
use App\Services\Grading\GradeCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT tạo, sửa, xóa điểm. Kiểm quyền bằng ScorePolicy, kiểm nghiệp vụ,
 * rồi ghi score_audit_logs trong cùng một transaction.
 *
 * Khoảng điểm 0 đến 10 do FormRequest kiểm; CSDL là chốt chặn cuối (CHECK).
 */
final class ScoreEntryService
{
    private const ACTION_CREATED = 'created';

    private const ACTION_UPDATED = 'updated';

    private const ACTION_DELETED = 'deleted';

    /**
     * Tạo ô điểm mới (nháp) hoặc sửa giá trị của ô đã có.
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu sai nghiệp vụ.
     *
     * @param string $value điểm dạng chuỗi số, ví dụ "8", "7.5", "9.25"
     */
    public function save(
        User $actor,
        Student $student,
        Subject $subject,
        Semester $semester,
        ScoreType $type,
        int $seq,
        string $value,
    ): Score {
        return DB::transaction(function () use ($actor, $student, $subject, $semester, $type, $seq, $value): Score {
            $score = Score::query()
                ->where('student_id', $student->id)
                ->where('subject_id', $subject->id)
                ->where('semester_id', $semester->id)
                ->where('type', $type->value)
                ->where('seq', $seq)
                ->lockForUpdate()
                ->first();

            if ($score === null) {
                Gate::forUser($actor)->authorize('create', [Score::class, $student, $subject->id, $semester]);
            } else {
                Gate::forUser($actor)->authorize('update', $score);
            }

            $this->assertValidSlot($student, $subject, $semester, $type, $seq);

            // Giá trị đã được FormRequest giới hạn tối đa 2 chữ số thập phân, nên chỉ chuẩn hóa định dạng ở đây.
            $value = number_format((float) $value, 2, '.', '');

            return $score === null
                ? $this->create($actor, $student, $subject, $semester, $type, $seq, $value)
                : $this->update($actor, $score, $value);
        });
    }

    /** Xóa một điểm nháp. Log vẫn còn sau khi xóa (score_id về NULL). */
    public function delete(User $actor, Score $score): void
    {
        DB::transaction(function () use ($actor, $score): void {
            Gate::forUser($actor)->authorize('delete', $score);

            $this->log($actor, $score, self::ACTION_DELETED, $score->value, null, $score->status, null);

            $score->delete();
        });
    }

    private function create(
        User $actor,
        Student $student,
        Subject $subject,
        Semester $semester,
        ScoreType $type,
        int $seq,
        string $value,
    ): Score {
        $score = Score::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'semester_id' => $semester->id,
            'type' => $type,
            'seq' => $seq,
            'value' => $value,
            'score_date' => now()->toDateString(),
            'status' => ScoreStatus::Draft,
            'entered_by' => $actor->id,
        ]);

        $this->log($actor, $score, self::ACTION_CREATED, null, $score->value, null, $score->status);

        return $score;
    }

    private function update(User $actor, Score $score, string $value): Score
    {
        $oldValue = $score->value;

        if ($oldValue === $value) {
            return $score;
        }

        $score->update(['value' => $value, 'entered_by' => $actor->id]);

        $this->log($actor, $score, self::ACTION_UPDATED, $oldValue, $score->value, $score->status, $score->status);

        return $score;
    }

    private function assertValidSlot(Student $student, Subject $subject, Semester $semester, ScoreType $type, int $seq): void
    {
        if ($subject->type === SubjectType::Commented) {
            throw ValidationException::withMessages(['subject_id' => 'Môn nhận xét không nhập điểm số.']);
        }

        $maxSeq = $type === ScoreType::Regular
            ? $this->regularColumns($student, $subject, $semester)
            : 1;

        if ($seq < 1 || $seq > $maxSeq) {
            throw ValidationException::withMessages([
                'seq' => "Cột điểm không hợp lệ: điểm {$type->label()} tối đa {$maxSeq} cột.",
            ]);
        }
    }

    /** Số cột điểm thường xuyên tối đa của môn, theo khối của lớp học sinh trong năm học của học kỳ. */
    private function regularColumns(Student $student, Subject $subject, Semester $semester): int
    {
        $gradeLevel = SchoolClass::query()
            ->whereHas('classStudents', function (Builder $query) use ($student, $semester) {
                $query->where('student_id', $student->id)
                    ->where('academic_year_id', $semester->academic_year_id);
            })
            ->value('grade_level');

        if ($gradeLevel === null) {
            throw ValidationException::withMessages(['student_id' => 'Học sinh không thuộc lớp nào trong năm học này.']);
        }

        $periods = SubjectLevel::query()
            ->where('subject_id', $subject->id)
            ->where('grade_level', $gradeLevel)
            ->value('periods_per_year');

        if ($periods === null) {
            throw ValidationException::withMessages(['subject_id' => "Môn học này không có ở khối {$gradeLevel}."]);
        }

        return GradeCalculator::fromConfig()->regularCount((int) $periods);
    }

    private function log(
        User $actor,
        Score $score,
        string $action,
        ?string $oldValue,
        ?string $newValue,
        ?ScoreStatus $oldStatus,
        ?ScoreStatus $newStatus,
    ): void {
        ScoreAuditLog::create([
            'score_id' => $score->id,
            'student_id' => $score->student_id,
            'subject_id' => $score->subject_id,
            'semester_id' => $score->semester_id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'old_status' => $oldStatus?->value,
            'new_status' => $newStatus?->value,
            'changed_by' => $actor->id,
        ]);
    }
}