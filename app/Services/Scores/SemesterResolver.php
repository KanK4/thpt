<?php

namespace App\Services\Scores;

use App\Models\Semester;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Chọn học kỳ cho trang nhập điểm của giáo viên.
 * Danh sách: các học kỳ của năm học hiện tại của trường. Mặc định: học kỳ đang diễn ra theo ngày;
 * nếu hôm nay nằm ngoài mọi học kỳ (nghỉ giữa hai kỳ) thì lấy học kỳ chưa khóa có số lớn nhất,
 * và nếu đã khóa hết thì lấy học kỳ có số lớn nhất (chỉ để xem).
 */
final class SemesterResolver
{
    /** @return Collection<int, Semester> theo số học kỳ tăng dần */
    public function forSchool(int $schoolId): Collection
    {
        return Semester::query()
            ->where('school_id', $schoolId)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->orderBy('number')
            ->get();
    }

    /**
     * @param Collection<int, Semester> $semesters
     * @param int|null $requestedId học kỳ giáo viên chọn; không thuộc danh sách thì bỏ qua
     */
    public function pick(Collection $semesters, ?int $requestedId = null, ?CarbonInterface $today = null): ?Semester
    {
        if ($semesters->isEmpty()) {
            return null;
        }

        if ($requestedId !== null && ($requested = $semesters->firstWhere('id', $requestedId)) !== null) {
            return $requested;
        }

        $today ??= today();

        return $semesters->first(
            fn (Semester $semester): bool => $semester->start_date->lte($today) && $semester->end_date->gte($today),
        )
            ?? $semesters->filter(fn (Semester $semester): bool => ! $semester->isLocked())->sortByDesc('number')->first()
            ?? $semesters->sortByDesc('number')->first();
    }
}
