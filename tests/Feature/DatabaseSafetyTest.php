<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Test nền: chứng minh test đang chạy trên CSDL riêng và migration dựng đủ 33 bảng,
 * kèm ràng buộc điểm 0 đến 10 hoạt động ở tầng CSDL.
 */
class DatabaseSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'schools', 'users', 'sessions', 'students', 'teachers',
        'academic_years', 'semesters', 'classes', 'class_students', 'subjects', 'subject_levels', 'student_subjects', 'teaching_assignments',
        'scores', 'comment_results', 'score_audit_logs', 'term_results',
        'goals', 'combinations', 'combination_subjects', 'student_combinations',
        'periods', 'rooms', 'timetable_entries', 'timetable_changes', 'homeworks', 'homework_statuses', 'announcements', 'announcement_recipients',
        'ai_conversations', 'ai_messages', 'settings', 'activity_logs',
    ];

    public function test_dang_chay_tren_csdl_test(): void
    {
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
    }

    public function test_migration_dung_du_33_bang_cua_du_an(): void
    {
        $this->assertCount(33, self::TABLES);

        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Thiếu bảng $table");
        }
    }

    public function test_csdl_chan_diem_ngoai_thang_0_den_10(): void
    {
        // Tắt khóa ngoại để chỉ kiểm tra ràng buộc điểm (không phải dựng cả chuỗi dữ liệu cha)
        Schema::withoutForeignKeyConstraints(function () {
            DB::table('scores')->insert($this->scoreRow('10.00')); // hợp lệ: phải ghi được
            $this->assertSame(1, DB::table('scores')->count());

            foreach (['10.50', '-0.01'] as $bad) {
                try {
                    DB::table('scores')->insert($this->scoreRow($bad, seq: 2));
                    $this->fail("CSDL phải từ chối điểm $bad.");
                } catch (QueryException) {
                    $this->addToAssertionCount(1);
                }
            }
        });
    }

    private function scoreRow(string $value, int $seq = 1): array
    {
        return [
            'school_id' => 1, 'student_id' => 1, 'subject_id' => 1, 'semester_id' => 1,
            'type' => 'TX', 'seq' => $seq, 'value' => $value, 'score_date' => '2026-10-01',
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ];
    }
}
