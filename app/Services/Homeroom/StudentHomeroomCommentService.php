<?php

namespace App\Services\Homeroom;

use App\Models\ConductRating;
use App\Models\HomeroomComment;
use App\Models\Student;

/**
 * Nhận xét học bạ chung của GVCN mà HỌC SINH / PHỤ HUYNH được xem.
 * Không thêm cột chốt riêng: nhận xét của một học kỳ chỉ hiện khi GVCN ĐÃ CHỐT đánh giá rèn luyện
 * của em đó ở học kỳ ấy (ConductRating.published_at có giá trị). Chưa chốt thì không thấy.
 * Chỉ đọc, KHÔNG kiểm quyền (quyền do route can:view,student).
 * Kỳ xem: $semesterId nếu có đánh giá đã chốt, không thì kỳ mới nhất có đánh giá đã chốt (như StudentConductService).
 */
final class StudentHomeroomCommentService
{
    /** @return array{semester_label: string, content: string}|null */
    public function forStudent(Student $student, ?int $semesterId = null): ?array
    {
        $ratings = ConductRating::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->with('semester.academicYear')
            ->get();

        $rating = $semesterId !== null
            ? $ratings->firstWhere('semester_id', $semesterId)
            : $ratings->sortByDesc(fn (ConductRating $r) => $r->semester->start_date)->first();

        if ($rating === null) {
            return null;
        }

        $comment = HomeroomComment::query()
            ->where('student_id', $student->id)
            ->where('semester_id', $rating->semester_id)
            ->first();

        if ($comment === null) {
            return null;
        }

        $semester = $rating->semester;

        return [
            'semester_label' => "Học kỳ {$semester->number} · {$semester->academicYear->name}",
            'content' => $comment->content,
        ];
    }
}
