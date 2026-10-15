<?php

namespace Database\Seeders;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\SubjectType;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU: điểm gốc (không có ĐTB; ĐTB luôn tính khi cần).
 *  - Năm 2025-2026 (đã khóa): cả 2 học kỳ, toàn bộ điểm đã công bố.
 *  - Năm 2026-2027, học kỳ 1 (đang chạy): điểm thường xuyên đã công bố;
 *    điểm giữa kỳ đã công bố một phần, phần còn lại ở trạng thái NHÁP; chưa có điểm cuối kỳ.
 * Điểm sinh ngẫu nhiên có xu hướng, một số môn cố ý giảm để thử cảnh báo.
 */
class ScoreSeeder extends Seeder
{
    private const FLUSH_AT = 2000;

    public function run(): void
    {
        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        mt_srand(2027);

        $school = School::firstOrFail();
        $subjects = Subject::with('levels')->get();
        $semesters = Semester::with('academicYear')->orderBy('start_date')->get()->take(3); // bỏ HK2 năm sau (chưa tới)
        $today = now()->startOfDay();
        $now = now();

        // Lớp của từng học sinh theo từng năm học: [student_id][academic_year_id] => class_id
        $classOf = [];
        foreach (DB::table('class_students')->select('student_id', 'class_id', 'academic_year_id')->get() as $e) {
            $classOf[$e->student_id][$e->academic_year_id] = $e->class_id;
        }

        // Giáo viên (tài khoản) phụ trách từng cặp lớp-môn
        $teacherUser = [];
        foreach (TeachingAssignment::with('teacher')->get() as $a) {
            $teacherUser[$a->class_id . ':' . $a->subject_id] = $a->teacher->user_id;
        }

        $scores = [];
        $comments = [];

        foreach (Student::orderBy('id')->pluck('id') as $studentId) {
            $ability = $this->clamp(6.9 + $this->gauss() * 0.9, 4.5, 9.4);
            $drift = $this->gauss() * 0.15;
            $bias = [];
            $decline = [];
            foreach ($subjects as $s) {
                $bias[$s->id] = $this->gauss() * 0.6;
                $decline[$s->id] = mt_rand(1, 100) <= 8 ? 0.7 : 0.0; // ~8% môn bị giảm ở học kỳ hiện tại
            }

            foreach ($semesters as $t => $semester) {
                $classId = $classOf[$studentId][$semester->academic_year_id] ?? null;
                if ($classId === null) {
                    continue; // năm đó học sinh chưa học ở trường (khối 10 hiện tại)
                }
                $isCurrent = $semester->academicYear->is_current;
                [$txFrom, $txTo, $gkFrom, $gkTo, $ckFrom, $ckTo] = $this->windows($semester, $isCurrent, $today);

                foreach ($subjects as $subject) {
                    $by = $teacherUser[$classId . ':' . $subject->id] ?? null;

                    if ($subject->type === SubjectType::Commented) {
                        if (! $isCurrent) {
                            $comments[] = [
                                'school_id' => $school->id, 'student_id' => $studentId, 'subject_id' => $subject->id,
                                'semester_id' => $semester->id,
                                'result' => (mt_rand(1, 100) <= 96 ? CommentOutcome::Pass : CommentOutcome::Fail)->value,
                                'status' => ScoreStatus::Published->value, 'entered_by' => $by,
                                'created_at' => $now, 'updated_at' => $now,
                            ];
                        }
                        continue;
                    }

                    $mean = $ability + $bias[$subject->id] + $drift * $t - ($isCurrent ? $decline[$subject->id] : 0.0);
                    $count = $this->regularCount($subject->levels->first()->periods_per_year);

                    for ($seq = 1; $seq <= $count; $seq++) {
                        $scores[] = $this->row($school->id, $studentId, $subject->id, $semester->id, ScoreType::Regular, $seq,
                            $this->score($mean, 0.5), $this->dateBetween($txFrom, $txTo), true, $by, $now);
                    }

                    // Giữa kỳ: năm cũ luôn công bố; năm hiện tại công bố ~70% cặp lớp-môn, còn lại để nháp
                    $gkPublished = ! $isCurrent || (($classId * 7 + $subject->id * 3) % 10) < 7;
                    $scores[] = $this->row($school->id, $studentId, $subject->id, $semester->id, ScoreType::Midterm, 1,
                        $this->score($mean, 0.4), $this->dateBetween($gkFrom, $gkTo), $gkPublished, $by, $now);

                    if (! $isCurrent) {
                        $scores[] = $this->row($school->id, $studentId, $subject->id, $semester->id, ScoreType::Final, 1,
                            $this->score($mean, 0.4), $this->dateBetween($ckFrom, $ckTo), true, $by, $now);
                    }
                }

                if (count($scores) >= self::FLUSH_AT) {
                    DB::table('scores')->insert($scores);
                    $scores = [];
                }
            }
        }

        if ($scores) {
            DB::table('scores')->insert($scores);
        }
        foreach (array_chunk($comments, 1000) as $chunk) {
            DB::table('comment_results')->insert($chunk);
        }
    }

    /**
     * Số cột điểm thường xuyên theo số tiết cả năm, đọc từ config/grading.php.
     * Tạm đặt ở Seeder; GradeCalculator (giai đoạn 2) sẽ là nơi duy nhất giữ quy tắc này.
     */
    private function regularCount(int $periods): int
    {
        foreach (config('grading.regular_count_by_periods') as $rule) {
            if ($rule['max_periods'] === null || $periods <= $rule['max_periods']) {
                return $rule['count'];
            }
        }

        return 2;
    }

    /** Khoảng ngày sinh điểm: [TX từ, TX đến, GK từ, GK đến, CK từ, CK đến]. */
    private function windows(Semester $semester, bool $isCurrent, Carbon $today): array
    {
        $start = Carbon::parse($semester->start_date)->startOfDay();
        $end = Carbon::parse($semester->end_date)->startOfDay();

        if ($isCurrent) {
            return [$start->copy()->addDays(5), $today->copy()->subDays(2), $today->copy()->subDays(9), $today->copy()->subDay(), $end, $end];
        }

        $span = max(1, (int) $start->diffInDays($end));

        return [
            $start->copy()->addDays(7), $start->copy()->addDays((int) ($span * 0.55)),
            $start->copy()->addDays((int) ($span * 0.50)), $start->copy()->addDays((int) ($span * 0.60)),
            $end->copy()->subDays(12), $end->copy()->subDays(3),
        ];
    }

    private function row(int $schoolId, int $studentId, int $subjectId, int $semesterId, ScoreType $type, int $seq,
        float $value, Carbon $date, bool $published, ?int $by, Carbon $now): array
    {
        return [
            'school_id' => $schoolId, 'student_id' => $studentId, 'subject_id' => $subjectId, 'semester_id' => $semesterId,
            'type' => $type->value, 'seq' => $seq, 'value' => number_format($value, 2, '.', ''),
            'score_date' => $date->toDateString(),
            'status' => ($published ? ScoreStatus::Published : ScoreStatus::Draft)->value,
            'published_at' => $published ? $date->copy()->addDay()->min($now)->toDateTimeString() : null,
            'entered_by' => $by, 'created_at' => $now, 'updated_at' => $now,
        ];
    }

    private function dateBetween(Carbon $from, Carbon $to): Carbon
    {
        $days = max(0, (int) $from->diffInDays($to, false));

        return $from->copy()->addDays(mt_rand(0, $days));
    }

    private function score(float $mean, float $sd): float
    {
        return $this->clamp(round($mean + $this->gauss() * $sd, 1), 1.0, 10.0);
    }

    private function clamp(float $v, float $min, float $max): float
    {
        return max($min, min($max, $v));
    }

    /** Số ngẫu nhiên phân phối chuẩn (Box-Muller), trung bình 0, độ lệch 1. */
    private function gauss(): float
    {
        $u = mt_rand(1, 1000000) / 1000001;
        $v = mt_rand(1, 1000000) / 1000001;

        return sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }
}
