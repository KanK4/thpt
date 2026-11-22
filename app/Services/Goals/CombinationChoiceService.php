<?php

namespace App\Services\Goals;

use App\Enums\ScoreSource;
use App\Models\Combination;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * NƠI DUY NHẤT chọn, đổi nguồn điểm và bỏ tổ hợp của học sinh. Kiểm quyền bằng StudentPolicy::manage.
 * Luôn lưu academic_year_id = null (nghĩa là "năm mới nhất có điểm", đúng logic của CombinationScoreService).
 * Khóa dòng học sinh để hai yêu cầu cùng lúc không vượt giới hạn số tổ hợp.
 */
final class CombinationChoiceService
{
    /**
     * Chọn tổ hợp mới hoặc đổi nguồn điểm của tổ hợp đã chọn.
     * Ném AuthorizationException nếu không có quyền, ValidationException nếu sai nghiệp vụ.
     */
    public function save(User $actor, Student $student, int $combinationId, ScoreSource $source): StudentCombination
    {
        return DB::transaction(function () use ($actor, $student, $combinationId, $source): StudentCombination {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);

            Gate::forUser($actor)->authorize('manage', $student);

            if (! Combination::query()->whereKey($combinationId)->exists()) {
                throw ValidationException::withMessages(['combination_id' => 'Tổ hợp không hợp lệ.']);
            }

            $choice = StudentCombination::query()
                ->where('student_id', $student->id)
                ->where('combination_id', $combinationId)
                ->first();

            if ($choice !== null) {
                $choice->update(['score_source' => $source, 'academic_year_id' => null]);

                return $choice;
            }

            $max = (int) config('grading.goals.max_combinations');

            if (StudentCombination::query()->where('student_id', $student->id)->count() >= $max) {
                throw ValidationException::withMessages(['combination_id' => "Bạn chỉ chọn được tối đa {$max} tổ hợp."]);
            }

            return StudentCombination::create([
                'student_id' => $student->id,
                'combination_id' => $combinationId,
                'score_source' => $source,
                'academic_year_id' => null,
            ]);
        });
    }

    /** Bỏ một tổ hợp của chính học sinh. */
    public function remove(User $actor, Student $student, StudentCombination $choice): void
    {
        DB::transaction(function () use ($actor, $student, $choice): void {
            Gate::forUser($actor)->authorize('manage', $student);

            if ($choice->student_id !== $student->id) {
                throw new AuthorizationException('Lựa chọn không thuộc học sinh này.');
            }

            $choice->delete();
        });
    }
}