<?php

namespace Database\Seeders;

use App\Enums\AnnouncementType;
use App\Enums\AttendanceStatus;
use App\Enums\CommentOutcome;
use App\Enums\ConductLevel;
use App\Enums\HomeworkKind;
use App\Enums\LeaveStatus;
use App\Enums\MessageRole;
use App\Enums\Role;
use App\Enums\ScoreSource;
use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use App\Enums\StudentStatus;
use App\Enums\SubjectType;
use App\Http\Controllers\TeacherReplyController;
use App\Models\AcademicYear;
use App\Models\AiConversation;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\Combination;
use App\Models\CommentResult;
use App\Models\ConductRating;
use App\Models\Goal;
use App\Models\HomeroomComment;
use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\LeaveRequest;
use App\Models\PeriodAttendance;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DỮ LIỆU MẪU: một học sinh lớp 12A1 có đầy đủ dữ liệu để xem giao diện hoàn chỉnh.
 * Đăng nhập: HS999 / Hocsinh@12345 (phụ huynh: PH999 / Phuhuynh@12345).
 *
 * Có đủ 6 học kỳ (HK1 và HK2 của lớp 10, 11, 12), mỗi môn tính điểm đủ TX1-TX4, GK, CK.
 * Điểm trung bình 6 học kỳ lên xuống 7 - 4 - 6 - 8 - 5 - 9, để xem đủ mọi trạng thái giao diện.
 * HK2 lớp 12 được nạp cả khi chưa tới ngày (kể cả chuyên cần, đề ngày trong tương lai).
 * Không xóa, không sửa dữ liệu của người khác. Chạy lại: điểm, nhận xét, mục tiêu, chuyên cần
 * của riêng HS999 được đặt lại theo mẫu, không bị trùng.
 * Có thêm cho cả trường khi còn thiếu: năm học lớp 10, lớp 10A1 / 11A1 của các năm cũ kèm phân công,
 * và vài bài tập mẫu nếu lớp 12A1 còn dưới 3 bài sắp đến hạn.
 *
 * Chạy: php artisan db:seed --class=HocSinhHoanThienSeeder
 */
class HocSinhHoanThienSeeder extends Seeder
{
    private const CODE = '999';

    private const NAME = 'Trần Minh Khôi';

    private const PARENT = 'Trần Văn Hùng';

    /**
     * ĐTB môn: [10-HK1, 10-HK2, 11-HK1, 11-HK2, 12-HK1, 12-HK2].
     * Trung bình 10 môn của từng cột đúng bằng 7,0 - 4,0 - 6,0 - 8,0 - 5,0 - 9,0.
     */
    private const AVERAGES = [
        'TOAN' => [7.5, 3.5, 6.2, 8.6, 5.8, 9.4],
        'VAN' => [6.0, 4.6, 5.6, 6.8, 7.6, 7.0],
        'ANH' => [8.0, 5.6, 7.0, 9.0, 4.2, 9.4],
        'LY' => [6.4, 3.0, 5.0, 7.8, 4.0, 9.2],
        'HOA' => [5.4, 2.5, 4.4, 7.0, 3.2, 8.8],
        'SINH' => [6.8, 4.0, 6.2, 7.6, 5.2, 9.0],
        'SU' => [7.2, 4.2, 6.4, 8.2, 4.8, 9.2],
        'DIA' => [7.4, 4.4, 6.6, 8.0, 5.3, 9.3],
        'GDKTPL' => [7.8, 4.2, 6.4, 8.4, 4.4, 9.1],
        'TIN' => [7.5, 4.0, 6.2, 8.6, 5.5, 9.6],
    ];

    /** Nhận xét môn tính điểm theo mức ĐTB: từ điểm này trở lên thì dùng câu tương ứng. */
    private const SCORE_COMMENTS = [
        '8.0' => 'Nắm bài chắc, làm tốt câu vận dụng. Tiếp tục phát huy.',
        '6.5' => 'Hiểu bài, cần cẩn thận hơn để không mất điểm đáng tiếc.',
        '5.0' => 'Kiến thức cơ bản còn chưa vững, cần ôn lại đều mỗi tuần.',
        '0.0' => 'Kết quả chưa đạt. Em cần học lại phần cơ bản và hỏi thầy cô khi chưa hiểu.',
    ];

    /** Rèn luyện và nhận xét chủ nhiệm của 6 học kỳ: đủ cả Tốt, Khá, Đạt, Chưa đạt. */
    private const EVALUATIONS = [
        [ConductLevel::Kha, 'Thực hiện đúng nội quy.', 'Em hòa đồng, học khá. Cần chủ động phát biểu hơn.'],
        [ConductLevel::ChuaDat, 'Nghỉ học và đi muộn nhiều lần.', 'Kết quả giảm sâu ở hầu hết các môn. Gia đình cần phối hợp nhắc nhở em.'],
        [ConductLevel::Dat, 'Đã có chuyển biến, cần giữ đều.', 'Em đã cố gắng trở lại, nên dành thêm thời gian cho môn Hóa học.'],
        [ConductLevel::Tot, 'Gương mẫu, tích cực giúp đỡ bạn bè.', 'Em tiến bộ rõ rệt, có trách nhiệm với tập thể. Rất đáng khen.'],
        [ConductLevel::Kha, 'Còn đi muộn một số buổi.', 'Điểm giữa năm giảm nhiều, em cần tập trung lại cho kỳ thi cuối cấp.'],
        [ConductLevel::Tot, 'Tích cực, đi học đầy đủ hơn.', 'Em bứt phá rất tốt ở học kỳ cuối. Cần giữ phong độ ở môn Ngữ văn.'],
    ];

    private const SUBJECT_COMMENTS = [
        'GDTC' => 'Rèn luyện đều, có tinh thần đồng đội.',
        'HDTN' => 'Nhiệt tình trong hoạt động tập thể.',
    ];

    private Student $student;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        DB::transaction(fn () => $this->seed());

        $this->command?->info('Đã tạo dữ liệu. Đăng nhập: HS999 / Hocsinh@12345 (phụ huynh: PH999 / Phuhuynh@12345).');
    }

    private function seed(): void
    {
        $year = AcademicYear::where('is_current', true)->firstOrFail();
        $class = SchoolClass::with('homeroomTeacher.user')
            ->where('school_id', $year->school_id)->where('academic_year_id', $year->id)->where('name', '12A1')->first();

        if ($class === null || $class->homeroomTeacher?->user === null) {
            throw new RuntimeException('Cần có lớp 12A1 của năm học hiện tại và lớp phải có giáo viên chủ nhiệm.');
        }

        $this->student = $this->account((int) $year->school_id);

        // Xếp lớp 10A1, 11A1, 12A1 qua 3 năm học; năm hoặc lớp cũ còn thiếu thì tạo thêm.
        $classes = [];
        foreach ([10, 11] as $grade) {
            $oldYear = $this->pastYear($year, 12 - $grade);
            $oldClass = $this->pastClass($oldYear, $class, $grade);
            $classes[$this->enroll($oldClass, $oldYear)->class_id] = [$oldYear, SchoolClass::findOrFail($oldClass->id)];
        }
        $classes[$this->enroll($class, $year)->class_id] = [$year, $class];

        $gvcn = (int) $class->homeroomTeacher->user_id;
        $semesters = collect();

        foreach ($classes as [$schoolYear, $schoolClass]) {
            foreach (Semester::where('academic_year_id', $schoolYear->id)->orderBy('number')->get() as $item) {
                $index = ($schoolClass->grade_level - 10) * 2 + $item->number - 1;
                $this->scoresAndComments($schoolClass, $item, $index);
                $this->evaluation($item, $gvcn, $index);
                $semesters->push($item);
            }
        }

        // Học kỳ đang diễn ra của năm nay: dùng cho điểm danh theo tiết.
        $semester = $semesters->last(fn (Semester $s): bool => (int) $s->academic_year_id === (int) $year->id
            && $s->start_date->lte(today()));
        if ($semester === null) {
            throw new RuntimeException('Năm học hiện tại chưa bắt đầu học kỳ nào.');
        }

        $this->attendance($classes, $semesters, $gvcn);
        $this->periodAttendance($class, $semesters->where('academic_year_id', $year->id));
        $this->leaveRequests($class, $gvcn);
        $this->homework($class);
        $this->goalsAndCombinations($year, $semesters->where('academic_year_id', $year->id));
        $this->notifications($class, $gvcn);
        $this->aiChats();

        if (! TimetableEntry::where('class_id', $class->id)->where('semester_id', $semester->id)->exists()) {
            $this->command?->warn('Lớp 12A1 chưa có thời khóa biểu. Nạp bằng: php artisan db:seed --class=TimetableSeeder (lệnh này xếp lại thời khóa biểu cả trường).');
        }
    }

    private function account(int $schoolId): Student
    {
        $student = Student::where('school_id', $schoolId)->where('student_code', self::CODE)->first();

        if ($student !== null) {
            if ($student->full_name !== self::NAME) {
                throw new RuntimeException('Mã học sinh '.self::CODE.' đang thuộc về người khác, không ghi đè.');
            }

            return $student;
        }

        if (User::whereIn('username', ['HS'.self::CODE, 'PH'.self::CODE])->exists()) {
            throw new RuntimeException('Tên đăng nhập HS999 hoặc PH999 đã được dùng, không ghi đè.');
        }

        $make = fn (string $username, string $password, Role $role, string $name): User => User::create([
            'school_id' => $schoolId, 'username' => $username, 'password' => $password, 'role' => $role,
            'full_name' => $name, 'must_change_password' => false, 'is_active' => true,
        ]);

        return Student::create([
            'school_id' => $schoolId,
            'user_id' => $make('HS'.self::CODE, 'Hocsinh@12345', Role::Student, self::NAME)->id,
            'parent_user_id' => $make('PH'.self::CODE, 'Phuhuynh@12345', Role::Guardian, self::PARENT)->id,
            'student_code' => self::CODE, 'full_name' => self::NAME, 'date_of_birth' => '2008-04-12',
            'gender' => 'Nam', 'phone' => '0912345678', 'parent_phone' => '0987654321',
            'address' => 'Số 12, đường Hoa Phượng, khu 3', 'status' => StudentStatus::Active,
        ]);
    }

    private function enroll(SchoolClass $class, AcademicYear $year): ClassStudent
    {
        return ClassStudent::firstOrCreate(
            ['student_id' => $this->student->id, 'academic_year_id' => $year->id],
            ['class_id' => $class->id, 'joined_at' => $year->start_date->toDateString()],
        );
    }

    /** Năm học cách năm hiện tại $ago năm; chưa có thì tạo cùng 2 học kỳ đã khóa điểm. */
    private function pastYear(AcademicYear $current, int $ago): AcademicYear
    {
        $from = $current->start_date->year - $ago;
        $year = AcademicYear::firstOrCreate(
            ['school_id' => $current->school_id, 'name' => $from.'-'.($from + 1)],
            ['start_date' => "{$from}-09-05", 'end_date' => ($from + 1).'-05-31', 'is_current' => false],
        );

        foreach ([1 => ["{$from}-09-05", ($from + 1).'-01-15'], 2 => [($from + 1).'-01-16', ($from + 1).'-05-31']] as $number => [$start, $end]) {
            $semester = Semester::firstOrCreate(
                ['academic_year_id' => $year->id, 'number' => $number],
                ['school_id' => $year->school_id, 'start_date' => $start, 'end_date' => $end],
            );
            if ($semester->wasRecentlyCreated) {
                $semester->forceFill(['grades_locked_at' => now()])->save();
            }
        }

        return $year;
    }

    /** Lớp 10A1 hoặc 11A1 của năm cũ; lớp mới tạo lấy giáo viên như 12A1. */
    private function pastClass(AcademicYear $year, SchoolClass $current, int $grade): SchoolClass
    {
        $class = SchoolClass::firstOrCreate(
            ['academic_year_id' => $year->id, 'name' => $grade.'A1'],
            [
                'school_id' => $year->school_id, 'grade_level' => $grade,
                'homeroom_teacher_id' => $current->homeroom_teacher_id,
            ],
        );

        if (! TeachingAssignment::where('class_id', $class->id)->exists()) {
            foreach (TeachingAssignment::where('class_id', $current->id)->get() as $assignment) {
                TeachingAssignment::create([
                    'school_id' => $class->school_id, 'class_id' => $class->id,
                    'teacher_id' => $assignment->teacher_id, 'subject_id' => $assignment->subject_id,
                ]);
            }
        }

        return $class;
    }

    /** Điểm TX1-TX4, GK, CK đã công bố; môn nhận xét; nhận xét của giáo viên bộ môn. */
    private function scoresAndComments(SchoolClass $class, Semester $semester, int $index): void
    {
        $start = $semester->start_date->copy()->startOfDay();
        // Học kỳ chưa tới thì rải ngày điểm trên cả học kỳ.
        $end = $start->gt(today())
            ? $semester->end_date->copy()->startOfDay()
            : today()->subDay()->min($semester->end_date)->max($start)->copy()->startOfDay();
        $span = (int) $start->diffInDays($end);
        $at = fn (float $ratio): Carbon => $start->copy()->addDays((int) round($span * $ratio));
        $teachers = TeachingAssignment::with('teacher')->where('class_id', $class->id)->get()->keyBy('subject_id');

        $subjects = Subject::where('school_id', $class->school_id)
            ->whereHas('levels', fn ($q) => $q->where('grade_level', $class->grade_level))->orderBy('id')->get();

        foreach ($subjects as $subject) {
            $by = $teachers->get($subject->id)?->teacher->user_id;
            $key = ['student_id' => $this->student->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id];
            $base = ['school_id' => $class->school_id];

            if ($subject->type === SubjectType::Commented) {
                // Một môn "Chưa đạt" ở học kỳ sa sút nhất (10-HK2).
                $passed = ! ($subject->code === 'GDTC' && $index === 1);
                CommentResult::updateOrCreate($key, $base + [
                    'result' => $passed ? CommentOutcome::Pass : CommentOutcome::Fail,
                    'status' => ScoreStatus::Published, 'entered_by' => $by,
                ]);
                $comment = $passed
                    ? (self::SUBJECT_COMMENTS[$subject->code] ?? null)
                    : 'Vắng nhiều buổi, chưa hoàn thành nội dung kiểm tra.';
            } else {
                $average = (self::AVERAGES[$subject->code] ?? [7.0, 4.0, 6.0, 8.0, 5.0, 9.0])[$index];
                // Văn HK2 lớp 12 có một điểm thấp dưới 5 dù học kỳ này điểm cao.
                $low = $subject->code === 'VAN' && $index === 5 ? 4.5 : null;
                // Thứ tự theo thời gian: TX1, TX2, GK, TX3, TX4, CK (điểm lên xuống xen kẽ).
                $ratios = [0.12, 0.30, 0.62, 0.80, 0.50, 0.96];
                foreach ($this->cells($average, $low) as $i => $value) {
                    [$type, $seq] = $i < 4 ? [ScoreType::Regular, $i + 1] : [$i === 4 ? ScoreType::Midterm : ScoreType::Final, 1];
                    $date = $at($ratios[$i]);
                    Score::updateOrCreate($key + ['type' => $type->value, 'seq' => $seq], $base + [
                        'value' => number_format($value, 2, '.', ''),
                        'score_date' => $date->toDateString(), 'status' => ScoreStatus::Published,
                        'published_at' => $date->copy()->addDay()->min(now()), 'entered_by' => $by,
                    ]);
                }
                $comment = collect(self::SCORE_COMMENTS)
                    ->first(fn (string $text, string $from): bool => $average >= (float) $from);
            }

            if ($by !== null && $comment !== null) {
                SubjectComment::updateOrCreate($key, $base + ['content' => $comment, 'written_by' => $by]);
            }
        }
    }

    /**
     * Sáu đầu điểm [TX1, TX2, TX3, TX4, GK, CK] (bước 0,25) có ĐTB môn làm tròn đúng bằng $average
     * theo công thức (TX + 2 x GK + 3 x CK) / 9.
     *
     * @param float|null $first ép điểm TX1 (để có một điểm thấp)
     * @return list<float>
     */
    private function cells(float $average, ?float $first = null): array
    {
        $round = fn (float $v): float => max(0, min(10, round($v * 4) / 4));
        $cells = array_map(fn (float $offset): float => $round($average + $offset), [-1.0, 1.0, 0.5, -0.5, -0.75, 0.5]);
        $cells[0] = $first ?? $cells[0];

        // Bù dần 0,25 vào TX2-TX4, rồi GK, CK cho tới khi tổng khớp (TX1 giữ nguyên).
        for ($turn = 0; $turn < 200; $turn++) {
            $diff = $average * 9 - ($cells[0] + $cells[1] + $cells[2] + $cells[3] + 2 * $cells[4] + 3 * $cells[5]);
            if (abs($diff) < 0.4) {
                break;
            }
            $i = 1 + $turn % 5;
            $cells[$i] = $round($cells[$i] + ($diff > 0 ? 0.25 : -0.25));
        }

        return $cells;
    }

    /** Rèn luyện đã chốt và nhận xét chủ nhiệm (cần có thì trang Kết quả mới hiện). */
    private function evaluation(Semester $semester, int $gvcn, int $index): void
    {
        $key = ['student_id' => $this->student->id, 'semester_id' => $semester->id];
        $base = ['school_id' => $this->student->school_id];
        [$level, $note, $comment] = self::EVALUATIONS[$index];

        ConductRating::updateOrCreate($key, $base + [
            'level' => $level, 'note' => $note, 'rated_by' => $gvcn, 'published_at' => now(),
        ]);
        HomeroomComment::updateOrCreate($key, $base + ['content' => $comment, 'written_by' => $gvcn]);
    }

    /**
     * Các ngày thứ 2 đến thứ 6 của học kỳ: kỳ đã bắt đầu thì lấy ngày đã qua (mới nhất trước),
     * kỳ chưa tới thì lấy từ ngày đầu kỳ.
     */
    private function schoolDays(Semester $semester): Collection
    {
        $future = $semester->start_date->gt(today());
        $first = $semester->start_date->copy()->startOfDay()->addDays(2);
        $last = $future
            ? $semester->end_date->copy()->startOfDay()
            : today()->subDay()->min($semester->end_date)->copy()->startOfDay();

        $days = collect();
        for ($day = $first->copy(); $day->lte($last); $day->addDay()) {
            if (! $day->isWeekend()) {
                $days->push($day->copy());
            }
        }

        return $future ? $days : $days->reverse()->values();
    }

    private function attendance(array $classes, Collection $semesters, int $gvcn): void
    {
        // Đặt lại chuyên cần của riêng học sinh mẫu.
        Attendance::where('student_id', $this->student->id)->delete();

        // Số buổi [đi muộn, vắng có phép, vắng không phép] của 6 học kỳ: học kỳ điểm thấp thì nghỉ nhiều.
        $plans = [[2, 1, 0], [6, 3, 5], [3, 2, 1], [1, 1, 0], [4, 3, 2], [1, 1, 1]];
        $notes = [
            'late' => ['Đến muộn 10 phút do hỏng xe', null],
            'excused' => ['Ốm, phụ huynh đã gọi báo', 'Việc gia đình', 'Đi khám sức khỏe'],
            'unexcused' => ['Chưa có đơn xin phép', null],
        ];

        foreach ($semesters as $semester) {
            [, $class] = collect($classes)->first(fn (array $c): bool => (int) $c[0]->id === (int) $semester->academic_year_id);
            $index = ($class->grade_level - 10) * 2 + $semester->number - 1;

            $marks = [];
            foreach ([AttendanceStatus::Late, AttendanceStatus::Excused, AttendanceStatus::Unexcused] as $k => $status) {
                for ($n = 0; $n < $plans[$index][$k]; $n++) {
                    $marks[] = [$status, $notes[$status->value][$n % count($notes[$status->value])]];
                }
            }

            $days = $this->schoolDays($semester);
            // Rải đều các lần nghỉ trên những ngày có thể, bắt đầu từ ngày thứ ba.
            $step = max(1, intdiv(max(0, $days->count() - 3), count($marks)));

            foreach ($marks as $n => [$status, $note]) {
                // Xáo thứ tự để các loại xen kẽ theo thời gian.
                $day = $days[2 + (($n * 5) % count($marks)) * $step] ?? null;
                if ($day === null) {
                    continue;
                }
                $on = $day->toDateString();
                // Ngày trong tương lai không đánh dấu là cả lớp đã được điểm danh.
                if ($day->lte(today()) && ! DB::table('attendance_days')->where('class_id', $class->id)->whereDate('attendance_date', $on)->exists()) {
                    DB::table('attendance_days')->insert([
                        'school_id' => $class->school_id, 'class_id' => $class->id, 'attendance_date' => $on,
                        'recorded_by' => $gvcn, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                Attendance::updateOrCreate(
                    ['student_id' => $this->student->id, 'attendance_date' => $on],
                    ['school_id' => $class->school_id, 'class_id' => $class->id, 'status' => $status, 'note' => $note, 'recorded_by' => $gvcn],
                );
            }
        }
    }

    /** Điểm danh theo tiết của năm nay, bám đúng thời khóa biểu lớp 12A1. */
    private function periodAttendance(SchoolClass $class, Collection $semesters): void
    {
        PeriodAttendance::where('student_id', $this->student->id)->delete();
        $teachers = TeachingAssignment::with('teacher')->where('class_id', $class->id)->get()->keyBy('subject_id');

        foreach ($semesters as $semester) {
            $slots = TimetableEntry::where('class_id', $class->id)->where('semester_id', $semester->id)
                ->orderBy('period_id')->get()->groupBy('day_of_week');
            $days = $this->schoolDays($semester);

            foreach ([
                [1, AttendanceStatus::Late, 'Vào lớp sau trống'],
                [9, AttendanceStatus::Excused, 'Xuống phòng y tế'],
                [15, AttendanceStatus::Unexcused, 'Tự ý ra ngoài'],
            ] as [$i, $status, $note]) {
                $date = $days[$i] ?? null;
                $entry = $date === null ? null : $slots->get($date->dayOfWeekIso)?->first();
                if ($entry === null) {
                    continue;
                }
                $on = $date->toDateString();
                $by = $teachers->get($entry->subject_id)?->teacher->user_id;
                $key = ['class_id' => $class->id, 'period_id' => $entry->period_id];
                $base = $key + ['school_id' => $class->school_id, 'subject_id' => $entry->subject_id];

                if ($date->lte(today()) && ! DB::table('period_attendance_sessions')->where($key)->whereDate('attendance_date', $on)->exists()) {
                    DB::table('period_attendance_sessions')->insert($base + [
                        'attendance_date' => $on, 'recorded_by' => $by, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                PeriodAttendance::create($base + [
                    'student_id' => $this->student->id, 'attendance_date' => $on,
                    'status' => $status, 'note' => $note, 'recorded_by' => $by,
                ]);
            }
        }
    }

    private function leaveRequests(SchoolClass $class, int $gvcn): void
    {
        // [từ ngày, đến ngày (so với hôm nay), lý do, trạng thái, phản hồi]
        foreach ([
            [3, 4, 'Gia đình có việc ở quê, xin phép cho con nghỉ 2 ngày.', LeaveStatus::Pending, null],
            [-16, -16, 'Con bị sốt, gia đình xin cho con nghỉ một ngày.', LeaveStatus::Approved, 'Đã nhận, em nhớ chép bài bù.'],
            [-30, -28, 'Xin nghỉ đi du lịch cùng gia đình.', LeaveStatus::Rejected, 'Trùng lịch kiểm tra, đề nghị gia đình sắp xếp lại.'],
            [12, 12, 'Xin nghỉ đi khám mắt định kỳ.', LeaveStatus::Cancelled, null],
        ] as [$from, $to, $reason, $status, $note]) {
            $decided = in_array($status, [LeaveStatus::Approved, LeaveStatus::Rejected], true);
            LeaveRequest::firstOrCreate(
                ['student_id' => $this->student->id, 'reason' => $reason],
                [
                    'school_id' => $class->school_id, 'class_id' => $class->id,
                    'from_date' => today()->addDays($from)->toDateString(), 'to_date' => today()->addDays($to)->toDateString(),
                    'status' => $status, 'requested_by' => $this->student->parent_user_id,
                    'decided_by' => $decided ? $gvcn : null,
                    'decided_at' => $decided ? today()->addDays(min($from, 0) - 1) : null,
                    'decision_note' => $note,
                ],
            );
        }
    }

    private function homework(SchoolClass $class): void
    {
        if (Homework::where('class_id', $class->id)->where('due_at', '>=', today())->count() < 3) {
            $assignments = TeachingAssignment::with('subject')->where('class_id', $class->id)
                ->orderBy('subject_id')->limit(4)->get();
            $plans = [
                [2, HomeworkKind::Test, 'Kiểm tra 15 phút', 'Ôn các bài đã học trong tuần.'],
                [4, HomeworkKind::Homework, 'Bài tập ôn tập chương', 'Làm các bài cuối chương trong sách giáo khoa.'],
                [7, HomeworkKind::Other, 'Chuẩn bị bài mới', 'Đọc trước bài tiếp theo và ghi lại câu hỏi.'],
                [12, HomeworkKind::Homework, 'Bài tập nhóm', 'Nhóm 4 người, mỗi nhóm nộp một bản.'],
            ];
            foreach ($assignments->values() as $i => $assignment) {
                [$days, $kind, $title, $note] = $plans[$i];
                Homework::firstOrCreate(
                    ['class_id' => $class->id, 'title' => "{$title} môn {$assignment->subject->name} (mẫu)", 'due_at' => today()->addDays($days)],
                    [
                        'school_id' => $class->school_id, 'subject_id' => $assignment->subject_id,
                        'teacher_id' => $assignment->teacher_id, 'kind' => $kind, 'description' => $note,
                    ],
                );
            }
        }

        // Làm xen kẽ để thấy cả hai trạng thái, ở bài đã qua và bài sắp tới.
        $past = 0;
        $upcoming = 0;
        foreach (Homework::where('class_id', $class->id)->orderBy('due_at')->orderBy('id')->get() as $homework) {
            $done = $homework->due_at->lt(today()) ? $past++ % 3 !== 1 : $upcoming++ % 3 === 0;
            $key = ['homework_id' => $homework->id, 'student_id' => $this->student->id];

            if ($done) {
                HomeworkStatus::firstOrCreate($key, ['completed_at' => now()->subDay()]);
            } else {
                HomeworkStatus::where($key)->delete();
            }
        }
    }

    /** @param Collection<int, Semester> $semesters hai học kỳ của năm nay */
    private function goalsAndCombinations(AcademicYear $year, Collection $semesters): void
    {
        $subjects = Subject::where('school_id', $this->student->school_id)->pluck('id', 'code');

        // Mỗi học kỳ có cả mục tiêu đã đạt và chưa đạt.
        $targets = [
            1 => ['' => '6.50', 'TOAN' => '8.00', 'ANH' => '7.00', 'VAN' => '7.00'],
            2 => ['' => '8.50', 'TOAN' => '9.00', 'ANH' => '9.50', 'VAN' => '8.00'],
        ];

        foreach ($semesters as $semester) {
            foreach ($targets[$semester->number] ?? [] as $code => $target) {
                if ($code !== '' && ! isset($subjects[$code])) {
                    continue;
                }
                Goal::updateOrCreate(
                    [
                        'student_id' => $this->student->id, 'academic_year_id' => $year->id,
                        'semester_id' => $semester->id, 'subject_id' => $code === '' ? null : $subjects[$code],
                    ],
                    ['school_id' => $this->student->school_id, 'target_value' => $target],
                );
            }
        }

        // D01 lấy điểm cả năm để xem nguồn điểm này khi đã đủ hai học kỳ.
        foreach (Combination::whereIn('code', ['A00', 'A01', 'D01'])->get() as $combination) {
            StudentCombination::updateOrCreate(
                ['student_id' => $this->student->id, 'combination_id' => $combination->id],
                [
                    'score_source' => $combination->code === 'D01' ? ScoreSource::Year : ScoreSource::Semester1,
                    'academic_year_id' => null,
                ],
            );
        }
    }

    /** Thông báo (có cả đã đọc và chưa đọc) và tin nhắn qua lại với giáo viên chủ nhiệm. */
    private function notifications(SchoolClass $class, int $gvcn): void
    {
        $me = (int) $this->student->user_id;
        $parent = (int) $this->student->parent_user_id;
        $who = self::NAME.' ('.self::CODE.')';
        $teacher = $class->homeroomTeacher->full_name;
        $family = [$me, $parent];

        // [người gửi, loại, tiêu đề, nội dung, người nhận, số ngày trước, đã đọc]
        $plans = [
            [$gvcn, AnnouncementType::General, 'Họp phụ huynh cuối học kỳ 1', 'Kính mời phụ huynh dự họp tổng kết học kỳ 1 tại phòng học của lớp.', $family, 9, true],
            [$gvcn, AnnouncementType::GradesPublished, 'Điểm cuối kỳ đã công bố', 'Lớp 12A1 đã có điểm cuối học kỳ 1, các em xem ở trang Điểm học tập.', $family, 2, false],
            [$gvcn, AnnouncementType::Timetable, 'Thời khóa biểu ôn tập', 'Các em xem thời khóa biểu ôn tập và chuẩn bị đề cương trước ngày thi.', $family, 4, true],
            [$gvcn, AnnouncementType::Homework, 'Nhắc nộp bài tập Toán', 'Các em hoàn thành bài ôn tập chương trước hạn.', $family, 1, false],
            [$me, AnnouncementType::General, TeacherReplyController::FROM_STUDENT.$who, "Thưa thầy cô, em xin hỏi lịch ôn tập của lớp ạ.\n— ".self::NAME, [$gvcn], 3, true],
            [$gvcn, AnnouncementType::General, TeacherReplyController::FROM_TEACHER.$who, "Lớp ôn vào chiều thứ Ba và thứ Năm, em nhớ mang đề cương.\n— {$teacher}", [$me], 2, false],
            [$parent, AnnouncementType::General, TeacherReplyController::FROM_GUARDIAN.$who, "Nhờ thầy cô cho gia đình biết tình hình học tập của cháu.\n— ".self::PARENT, [$gvcn], 5, true],
            [$gvcn, AnnouncementType::General, TeacherReplyController::FROM_TEACHER.$who, "Cháu học tốt, gia đình động viên cháu luyện thêm môn Ngữ văn.\n— {$teacher}", [$parent], 4, false],
        ];

        $service = new AnnouncementService();

        foreach ($plans as [$from, $type, $title, $body, $to, $ago, $read]) {
            if (Announcement::where('created_by', $from)->where('title', $title)->where('student_id', $this->student->id)->exists()) {
                continue;
            }
            $announcement = $service->createForUsers($class->school_id, $from, $type, $title, $body, null, $to, $this->student->id);
            Announcement::whereKey($announcement->id)->update(['created_at' => now()->subDays($ago)]);
            if ($read) {
                foreach (User::whereIn('id', $to)->get() as $reader) {
                    $service->markRead($reader, $announcement);
                }
            }
        }
    }

    private function aiChats(): void
    {
        // Chỉ bật Trợ lý AI khi trường chưa có cài đặt; nếu quản trị đã tắt thì giữ nguyên.
        Setting::firstOrCreate(
            ['school_id' => $this->student->school_id, 'setting_key' => config('ai.enabled_key')],
            ['setting_value' => '1'],
        );

        foreach ([
            'Cách ôn tập môn Toán (mẫu)' => [
                'Em nên ôn môn Toán thế nào trước kỳ thi?',
                "Em có thể chia thành 3 bước:\n1. Xem lại công thức và ví dụ trong vở.\n2. Làm lại các bài đã sai.\n3. Mỗi tuần làm thử một đề đúng thời gian.",
            ],
            'Cải thiện môn Ngữ văn (mẫu)' => [
                'Điểm Văn của em giảm, em nên làm gì?',
                "Em thử:\n1. Lập dàn ý trước khi viết.\n2. Mỗi tuần đọc một bài văn hay và ghi lại dẫn chứng.\n3. Nhờ thầy cô góp ý một bài viết.",
            ],
        ] as $title => [$question, $answer]) {
            $chat = AiConversation::withTrashed()->firstOrCreate(
                ['student_id' => $this->student->id, 'title' => $title],
                ['school_id' => $this->student->school_id],
            );
            if ($chat->wasRecentlyCreated) {
                $chat->messages()->create(['role' => MessageRole::User, 'content' => $question]);
                $chat->messages()->create(['role' => MessageRole::Assistant, 'content' => $answer]);
            }
        }
    }
}
