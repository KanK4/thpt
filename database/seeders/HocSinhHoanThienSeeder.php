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
 * HK2 lớp 12 được nạp cả khi chưa tới ngày, để xem giao diện lúc đã có đủ điểm.
 * Không xóa, không sửa dữ liệu của người khác. Chạy lại không bị trùng.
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

    /** Mức điểm theo môn: [10-HK1, 10-HK2, 11-HK1, 11-HK2, 12-HK1, 12-HK2]. Văn cố ý giảm ở 12-HK1 để thấy xu hướng. */
    private const LEVELS = [
        'TOAN' => [7.2, 7.6, 8.0, 8.3, 8.8, 8.9],
        'VAN' => [7.0, 7.3, 7.6, 7.8, 7.1, 7.5],
        'ANH' => [7.5, 7.9, 8.2, 8.5, 9.0, 9.1],
        'LY' => [7.0, 7.4, 7.8, 8.0, 8.5, 8.6],
        'HOA' => [6.8, 7.2, 7.5, 7.6, 7.9, 8.1],
        'SINH' => [6.9, 7.1, 7.4, 7.7, 7.6, 7.9],
        'SU' => [7.3, 7.6, 8.0, 8.2, 8.3, 8.4],
        'DIA' => [7.4, 7.8, 8.1, 8.3, 8.6, 8.7],
        'GDKTPL' => [8.0, 8.3, 8.6, 8.8, 9.2, 9.2],
        'TIN' => [8.1, 8.5, 8.8, 9.0, 9.4, 9.4],
    ];

    private const SUBJECT_COMMENTS = [
        'TOAN' => 'Tư duy tốt, làm chắc bài vận dụng. Tiếp tục luyện thêm câu vận dụng cao.',
        'VAN' => 'Có ý hay nhưng bài viết còn vội, cần lập dàn ý trước khi viết.',
        'ANH' => 'Phát âm tốt, từ vựng phong phú, tích cực nói trong giờ.',
        'LY' => 'Hiểu bản chất hiện tượng, cần cẩn thận hơn khi đổi đơn vị.',
        'HOA' => 'Có tiến bộ rõ, nên ôn kỹ phần bài tập hỗn hợp.',
        'SINH' => 'Nắm kiến thức khá, cần học đều phần di truyền.',
        'SU' => 'Nhớ sự kiện tốt, biết liên hệ thực tế.',
        'DIA' => 'Đọc biểu đồ và atlat thành thạo.',
        'GDKTPL' => 'Tham gia thảo luận sôi nổi, liên hệ pháp luật tốt.',
        'TIN' => 'Lập trình tốt, sẵn sàng hỗ trợ bạn cùng lớp.',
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
                $this->evaluation($item, $gvcn);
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
        $this->periodAttendance($class, $semester);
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
                CommentResult::updateOrCreate($key, $base + [
                    'result' => CommentOutcome::Pass, 'status' => ScoreStatus::Published, 'entered_by' => $by,
                ]);
            } else {
                $level = (self::LEVELS[$subject->code] ?? [8.0, 8.2, 8.4, 8.5])[$index];
                // [loại, lần, chênh so với mức môn, thời điểm trong học kỳ]
                $cells = [
                    [ScoreType::Regular, 1, -0.5, 0.12], [ScoreType::Regular, 2, 0.0, 0.30],
                    [ScoreType::Regular, 3, 0.25, 0.62], [ScoreType::Regular, 4, 0.5, 0.80],
                    [ScoreType::Midterm, 1, -0.25, 0.50], [ScoreType::Final, 1, 0.25, 0.96],
                ];
                foreach ($cells as [$type, $seq, $offset, $ratio]) {
                    $date = $at($ratio);
                    Score::updateOrCreate($key + ['type' => $type->value, 'seq' => $seq], $base + [
                        'value' => number_format(min(10, round(($level + $offset) * 4) / 4), 2, '.', ''),
                        'score_date' => $date->toDateString(), 'status' => ScoreStatus::Published,
                        'published_at' => $date->copy()->addDay()->min(now()), 'entered_by' => $by,
                    ]);
                }
            }

            if ($by !== null && isset(self::SUBJECT_COMMENTS[$subject->code])) {
                SubjectComment::firstOrCreate($key, $base + [
                    'content' => self::SUBJECT_COMMENTS[$subject->code], 'written_by' => $by,
                ]);
            }
        }
    }

    /** Rèn luyện đã chốt và nhận xét chủ nhiệm (cần có thì trang Kết quả mới hiện). */
    private function evaluation(Semester $semester, int $gvcn): void
    {
        $key = ['student_id' => $this->student->id, 'semester_id' => $semester->id];
        $base = ['school_id' => $this->student->school_id];

        ConductRating::updateOrCreate($key, $base + [
            'level' => ConductLevel::Tot, 'note' => 'Gương mẫu, tích cực giúp đỡ bạn bè.',
            'rated_by' => $gvcn, 'published_at' => now(),
        ]);
        HomeroomComment::firstOrCreate($key, $base + [
            'content' => 'Em chăm chỉ, có trách nhiệm với tập thể và tiến bộ đều ở các môn tự nhiên. Cần dành thêm thời gian cho môn Ngữ văn.',
            'written_by' => $gvcn,
        ]);
    }

    /** Các ngày thứ 2 đến thứ 6 đã qua của học kỳ, mới nhất trước. */
    private function schoolDays(Semester $semester): Collection
    {
        $days = collect();
        $day = today()->subDay()->min($semester->end_date)->copy()->startOfDay();
        while ($day->gt($semester->start_date->copy()->addDays(2))) {
            if (! $day->isWeekend()) {
                $days->push($day->copy());
            }
            $day->subDay();
        }

        return $days;
    }

    private function attendance(array $classes, Collection $semesters, int $gvcn): void
    {
        foreach ($semesters as $semester) {
            [$year, $class] = collect($classes)->first(fn (array $c): bool => (int) $c[0]->id === (int) $semester->academic_year_id);

            if (Attendance::where('student_id', $this->student->id)
                ->whereBetween('attendance_date', [$semester->start_date->toDateString(), $semester->end_date->toDateString()])->exists()) {
                continue;
            }

            $days = $this->schoolDays($semester);
            // [số ngày học tính từ gần nhất, trạng thái, ghi chú]
            $marks = $year->is_current ? [
                [3, AttendanceStatus::Late, 'Đến muộn 10 phút do hỏng xe'],
                [12, AttendanceStatus::Excused, 'Ốm, phụ huynh đã gọi báo'],
                [31, AttendanceStatus::Late, null],
                [46, AttendanceStatus::Excused, 'Việc gia đình'],
                [63, AttendanceStatus::Unexcused, 'Chưa có đơn xin phép'],
            ] : [
                [20, AttendanceStatus::Excused, 'Đi khám sức khỏe'],
                [55, AttendanceStatus::Late, null],
            ];

            foreach ($marks as [$i, $status, $note]) {
                if (! isset($days[$i])) {
                    continue;
                }
                $on = $days[$i]->toDateString();
                if (! DB::table('attendance_days')->where('class_id', $class->id)->whereDate('attendance_date', $on)->exists()) {
                    DB::table('attendance_days')->insert([
                        'school_id' => $class->school_id, 'class_id' => $class->id, 'attendance_date' => $on,
                        'recorded_by' => $gvcn, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                Attendance::create([
                    'school_id' => $class->school_id, 'class_id' => $class->id, 'student_id' => $this->student->id,
                    'attendance_date' => $on, 'status' => $status, 'note' => $note, 'recorded_by' => $gvcn,
                ]);
            }
        }
    }

    /** Điểm danh theo tiết, bám đúng thời khóa biểu lớp 12A1. */
    private function periodAttendance(SchoolClass $class, Semester $semester): void
    {
        if (PeriodAttendance::where('student_id', $this->student->id)->exists()) {
            return;
        }

        $slots = TimetableEntry::where('class_id', $class->id)->where('semester_id', $semester->id)
            ->orderBy('period_id')->get()->groupBy('day_of_week');
        $teachers = TeachingAssignment::with('teacher')->where('class_id', $class->id)->get()->keyBy('subject_id');
        $days = $this->schoolDays($semester);

        foreach ([[2, AttendanceStatus::Late, 'Vào lớp sau trống'], [17, AttendanceStatus::Excused, 'Xuống phòng y tế']] as [$i, $status, $note]) {
            $date = $days[$i] ?? null;
            $entry = $date === null ? null : $slots->get($date->dayOfWeekIso)?->first();
            if ($entry === null) {
                continue;
            }
            $on = $date->toDateString();
            $by = $teachers->get($entry->subject_id)?->teacher->user_id;
            $key = ['class_id' => $class->id, 'period_id' => $entry->period_id];
            $base = $key + ['school_id' => $class->school_id, 'subject_id' => $entry->subject_id];

            if (! DB::table('period_attendance_sessions')->where($key)->whereDate('attendance_date', $on)->exists()) {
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

        // Bài đã qua hạn: đã làm hết. Bài sắp tới: làm xen kẽ để thấy cả hai trạng thái.
        $upcoming = 0;
        foreach (Homework::where('class_id', $class->id)->orderBy('due_at')->orderBy('id')->get() as $homework) {
            if ($homework->due_at->lt(today()) || $upcoming++ % 3 === 0) {
                HomeworkStatus::firstOrCreate(
                    ['homework_id' => $homework->id, 'student_id' => $this->student->id],
                    ['completed_at' => now()->subDay()],
                );
            }
        }
    }

    /** @param Collection<int, Semester> $semesters hai học kỳ của năm nay */
    private function goalsAndCombinations(AcademicYear $year, Collection $semesters): void
    {
        $subjects = Subject::where('school_id', $this->student->school_id)->pluck('id', 'code');

        foreach ($semesters as $semester) {
            foreach ([null => '8.50', 'TOAN' => '9.00', 'ANH' => '9.00', 'VAN' => '8.00'] as $code => $target) {
                if ($code !== '' && ! isset($subjects[$code])) {
                    continue;
                }
                Goal::firstOrCreate(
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
