<?php

namespace Database\Seeders;

use App\Enums\SubjectType;
use App\Models\AcademicYear;
use App\Models\Combination;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectLevel;
use Illuminate\Database\Seeder;

/**
 * DỮ LIỆU MẪU: trường, 2 năm học, học kỳ, môn học, tổ hợp, tiết học, phòng.
 * Số tiết cả năm dùng để tính số cột điểm thường xuyên theo config/grading.php.
 */
class AcademicSeeder extends Seeder
{
    /** [mã, tên, loại, số tiết cả năm (mẫu: dùng chung cho cả 3 khối)] */
    public const SUBJECTS = [
        ['TOAN', 'Toán', SubjectType::Scored, 105],
        ['VAN', 'Ngữ văn', SubjectType::Scored, 105],
        ['ANH', 'Tiếng Anh', SubjectType::Scored, 105],
        ['LY', 'Vật lí', SubjectType::Scored, 70],
        ['HOA', 'Hóa học', SubjectType::Scored, 70],
        ['SINH', 'Sinh học', SubjectType::Scored, 70],
        ['SU', 'Lịch sử', SubjectType::Scored, 52],
        ['DIA', 'Địa lí', SubjectType::Scored, 52],
        ['GDKTPL', 'Giáo dục kinh tế và pháp luật', SubjectType::Scored, 52],
        ['TIN', 'Tin học', SubjectType::Scored, 70],
        ['GDTC', 'Giáo dục thể chất', SubjectType::Commented, 70],
        ['HDTN', 'Hoạt động trải nghiệm', SubjectType::Commented, 105],
    ];

    public function run(): void
    {
        $school = School::create(['name' => 'Trường THPT ABC', 'code' => 'THPTABC', 'is_active' => true]);

        $previous = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2025-2026',
            'start_date' => '2025-09-05', 'end_date' => '2026-05-31', 'is_current' => false,
        ]);
        $current = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);

        foreach ([$previous, $current] as $year) {
            $startYear = (int) substr($year->name, 0, 4);
            $semesters = [
                Semester::create([
                    'school_id' => $school->id, 'academic_year_id' => $year->id, 'number' => 1,
                    'start_date' => "$startYear-09-05", 'end_date' => ($startYear + 1) . '-01-15',
                ]),
                Semester::create([
                    'school_id' => $school->id, 'academic_year_id' => $year->id, 'number' => 2,
                    'start_date' => ($startYear + 1) . '-01-16', 'end_date' => ($startYear + 1) . '-05-31',
                ]),
            ];

            // Năm học cũ: điểm đã khóa
            if (! $year->is_current) {
                foreach ($semesters as $semester) {
                    $semester->forceFill(['grades_locked_at' => now()])->save();
                }
            }
        }

        $ids = [];
        foreach (self::SUBJECTS as [$code, $name, $type, $periods]) {
            $subject = Subject::create([
                'school_id' => $school->id, 'code' => $code, 'name' => $name, 'type' => $type, 'is_elective' => false,
            ]);
            foreach ([10, 11, 12] as $grade) {
                SubjectLevel::create(['subject_id' => $subject->id, 'grade_level' => $grade, 'periods_per_year' => $periods]);
            }
            $ids[$code] = $subject->id;
        }

        $combinations = [
            ['A00', 'Toán, Vật lí, Hóa học', ['TOAN', 'LY', 'HOA']],
            ['A01', 'Toán, Vật lí, Tiếng Anh', ['TOAN', 'LY', 'ANH']],
            ['B00', 'Toán, Hóa học, Sinh học', ['TOAN', 'HOA', 'SINH']],
            ['C00', 'Ngữ văn, Lịch sử, Địa lí', ['VAN', 'SU', 'DIA']],
            ['D01', 'Toán, Ngữ văn, Tiếng Anh', ['TOAN', 'VAN', 'ANH']],
        ];
        foreach ($combinations as [$code, $name, $codes]) {
            Combination::create(['code' => $code, 'name' => $name])
                ->subjects()->attach(array_map(fn ($c) => $ids[$c], $codes));
        }

        $times = [
            1 => ['07:00', '07:45'], 2 => ['07:50', '08:35'], 3 => ['08:55', '09:40'], 4 => ['09:45', '10:30'], 5 => ['10:35', '11:20'],
            6 => ['13:30', '14:15'], 7 => ['14:20', '15:05'], 8 => ['15:25', '16:10'], 9 => ['16:15', '17:00'], 10 => ['17:05', '17:50'],
        ];
        foreach ($times as $number => [$start, $end]) {
            Period::create(['school_id' => $school->id, 'number' => $number, 'start_time' => $start, 'end_time' => $end]);
        }

        foreach (['A101', 'A102', 'A201', 'A202', 'A301', 'A302', 'B101', 'B102', 'B201', 'B202', 'B301', 'B302', 'Phòng thí nghiệm Hóa', 'Phòng thí nghiệm Lý'] as $name) {
            Room::create(['school_id' => $school->id, 'name' => $name, 'capacity' => 45]);
        }
    }
}
