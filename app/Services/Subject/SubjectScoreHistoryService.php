<?php

namespace App\Services\Subject;

use App\Enums\ScoreAuditAction;
use App\Enums\ScoreType;
use App\Models\ClassStudent;
use App\Models\Score;
use App\Models\ScoreAuditLog;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use InvalidArgumentException;

/**
 * Lịch sử sửa điểm (score_audit_logs) của MỘT môn của MỘT lớp trong một học kỳ. Chỉ đọc, KHÔNG kiểm quyền
 * (quyền do route can:view,assignment). Chỉ lấy nhật ký của đúng môn của phân công và của học sinh thuộc lớp
 * trong năm học của học kỳ, nên không lộ điểm môn khác. Nhật ký không lưu loại cột điểm: điểm đã xóa
 * (score_id về NULL) không biết cột nào, hiện là "Điểm đã xóa".
 */
final class SubjectScoreHistoryService
{
    public const LIMIT = 200;

    /**
     * @return array{
     *     rows: list<array{at: string, student_id: int, student_code: string, student_name: string, column: ?string, action: string, change: string, actor: ?string, reason: ?string}>,
     *     total: int,
     *     limited: bool,
     *     counts: array<string, int>
     * } counts[giá trị action] = số dòng (không theo bộ lọc hành động); total = số dòng khớp bộ lọc
     */
    public function build(TeachingAssignment $assignment, Semester $semester, ?ScoreAuditAction $action = null): array
    {
        $assignment->loadMissing('schoolClass');
        $class = $assignment->schoolClass;

        if ((int) $semester->academic_year_id !== (int) $class->academic_year_id) {
            throw new InvalidArgumentException('Học kỳ không thuộc năm học của lớp.');
        }

        $studentIds = ClassStudent::query()
            ->where('class_id', $class->id)
            ->where('academic_year_id', $semester->academic_year_id)
            ->pluck('student_id')
            ->all();

        $base = ScoreAuditLog::query()
            ->where('subject_id', $assignment->subject_id)
            ->where('semester_id', $semester->id)
            ->whereIn('student_id', $studentIds);

        $counts = [];
        foreach ((clone $base)->selectRaw('action, count(*) as total')->groupBy('action')->get() as $row) {
            $counts[(string) $row->action] = (int) $row->total;
        }

        $filtered = clone $base;
        if ($action !== null) {
            $filtered->where('action', $action->value);
        }

        $total = (clone $filtered)->count();

        $logs = $filtered
            ->with(['score:id,type,seq', 'changedBy:id,full_name', 'student:id,student_code,full_name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        $rows = [];

        foreach ($logs as $log) {
            $kind = ScoreAuditAction::tryFrom((string) $log->action);
            $old = self::fmt($log->old_value);
            $new = self::fmt($log->new_value);

            $rows[] = [
                'at' => $log->created_at?->format('d/m/Y H:i') ?? '',
                'student_id' => (int) $log->student_id,
                'student_code' => (string) ($log->student?->student_code ?? ''),
                'student_name' => (string) ($log->student?->full_name ?? ''),
                'column' => $this->column($log->score),
                'action' => $kind?->label() ?? (string) $log->action,
                'change' => match (true) {
                    $old !== null && $new !== null && $old !== $new => "{$old} → {$new}",
                    $new !== null => $new,
                    $old !== null => $old,
                    default => '—',
                },
                'actor' => $log->changedBy?->full_name,
                'reason' => $log->reason,
            ];
        }

        return ['rows' => $rows, 'total' => $total, 'limited' => $total > self::LIMIT, 'counts' => $counts];
    }

    private function column(?Score $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return $score->type === ScoreType::Regular ? 'TX'.$score->seq : $score->type->value;
    }

    /** "8.00" thành "8", "8.50" thành "8,5". */
    private static function fmt(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',');
    }
}
