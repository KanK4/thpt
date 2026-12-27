<?php

namespace Database\Seeders;

use App\Enums\AnnouncementType;
use App\Enums\AttendanceStatus;
use App\Enums\ConductLevel;
use App\Enums\LeaveStatus;
use App\Http\Controllers\TeacherReplyController;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\ConductRating;
use App\Models\HomeroomComment;
use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\LeaveRequest;
use App\Models\PeriodAttendance;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectComment;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Services\Announcements\AnnouncementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DỮ LIỆU MẪU để xem giao diện: chuyên cần, đơn xin nghỉ, hạnh kiểm, nhận xét, bài đã làm, tin nhắn.
 * Áp dụng cho lớp của HS001 (12A1); riêng HS001 có đủ mọi trạng thái.
 * Chỉ THÊM, không xóa, không ghi đè dữ liệu đã có; chạy lại không bị trùng.
 * Chạy riêng trên CSDL đang có: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        $student = Student::where('student_code', '001')->firstOrFail();
        $year = AcademicYear::where('school_id', $student->school_id)->where('is_current', true)->firstOrFail();
        $class = SchoolClass::with('homeroomTeacher')->findOrFail(
            ClassStudent::where('student_id', $student->id)->where('academic_year_id', $year->id)->value('class_id'),
        );
        $semesters = Semester::where('academic_year_id', $year->id)->orderBy('number')->get();
        $semester = $semesters->last(fn (Semester $s): bool => $s->start_date->lte(today())) ?? $semesters->first();

        $mates = Student::whereIn('id', ClassStudent::where('class_id', $class->id)->select('student_id'))
            ->orderBy('student_code')->get();
        $gvcn = (int) $class->homeroomTeacher->user_id;

        // Các ngày học (thứ 2 đến thứ 7) đã qua của học kỳ, mới nhất trước.
        $days = [];
        $day = today()->subDay()->min($semester->end_date)->copy()->startOfDay();
        while ($day->gte($semester->start_date->copy()->addDays(2))) {
            if (! $day->isSunday()) {
                $days[] = $day->copy();
            }
            $day->subDay();
        }

        $this->dailyAttendance($class, $student, $mates, $days, $gvcn);
        $this->periodAttendance($class, $semester, $student, $mates, $days);
        $this->leaveRequests($class, $student, $mates, $gvcn);
        $this->conductAndComments($student, $mates, $gvcn);
        $this->homeworkDone($class, $student, $mates);
        $this->messages($class, $student);
    }

    /** Điểm danh ngày của GVCN. Ngày lớp đã điểm danh sẵn thì giữ nguyên. */
    private function dailyAttendance(SchoolClass $class, Student $main, $mates, array $days, int $by): void
    {
        // HS001: [vị trí ngày học tính từ gần nhất, trạng thái, ghi chú]
        $mine = [
            2 => [AttendanceStatus::Late, 'Đến muộn 10 phút do hỏng xe'],
            8 => [AttendanceStatus::Excused, 'Ốm, phụ huynh đã gọi báo'],
            19 => [AttendanceStatus::Unexcused, null],
            27 => [AttendanceStatus::Late, null],
            41 => [AttendanceStatus::Excused, 'Việc gia đình'],
            55 => [AttendanceStatus::Unexcused, 'Không liên lạc được với phụ huynh'],
        ];
        $statuses = [AttendanceStatus::Excused, AttendanceStatus::Late, AttendanceStatus::Unexcused];
        $others = $mates->where('id', '!=', $main->id)->values();

        foreach ($days as $i => $date) {
            $taken = DB::table('attendance_days')->where('class_id', $class->id)
                ->whereDate('attendance_date', $date->toDateString())->exists();
            if ($taken) {
                continue;
            }
            DB::table('attendance_days')->insert([
                'school_id' => $class->school_id, 'class_id' => $class->id,
                'attendance_date' => $date->toDateString(), 'recorded_by' => $by,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $marks = [];
            if (isset($mine[$i])) {
                $marks[] = [$main->id, ...$mine[$i]];
            }
            if ($others->isNotEmpty()) {
                // Mỗi ngày 0 đến 2 bạn khác vắng hoặc muộn.
                for ($n = 0; $n < $i % 3; $n++) {
                    $marks[] = [$others[($i * 5 + $n * 11) % $others->count()]->id, $statuses[($i + $n) % 3], null];
                }
            }

            foreach ($marks as [$studentId, $status, $note]) {
                if (Attendance::where('student_id', $studentId)->whereDate('attendance_date', $date->toDateString())->exists()) {
                    continue;
                }
                Attendance::create([
                    'school_id' => $class->school_id, 'class_id' => $class->id, 'student_id' => $studentId,
                    'attendance_date' => $date->toDateString(), 'status' => $status, 'note' => $note, 'recorded_by' => $by,
                ]);
            }
        }
    }

    /** Điểm danh theo tiết, bám đúng thời khóa biểu của lớp. */
    private function periodAttendance(SchoolClass $class, Semester $semester, Student $main, $mates, array $days): void
    {
        $slots = TimetableEntry::where('class_id', $class->id)->where('semester_id', $semester->id)
            ->orderBy('period_id')->get()->groupBy('day_of_week');
        $teachers = TeachingAssignment::with('teacher')->where('class_id', $class->id)->get()->keyBy('subject_id');
        $mine = [
            1 => [AttendanceStatus::Late, 'Vào lớp sau trống'],
            5 => [AttendanceStatus::Unexcused, null],
            12 => [AttendanceStatus::Excused, 'Xuống phòng y tế'],
            23 => [AttendanceStatus::Late, null],
        ];
        $other = $mates->firstWhere('id', '!=', $main->id);

        foreach (array_slice($days, 0, 30) as $i => $date) {
            $list = $slots->get($date->dayOfWeekIso);
            if ($list === null) {
                continue;
            }
            $entry = $list->values()[$i % $list->count()];
            $key = ['class_id' => $class->id, 'period_id' => $entry->period_id];
            $on = $date->toDateString();
            if (DB::table('period_attendance_sessions')->where($key)->whereDate('attendance_date', $on)->exists()) {
                continue;
            }
            $by = $teachers->get($entry->subject_id)?->teacher->user_id;
            $base = $key + ['school_id' => $class->school_id, 'subject_id' => $entry->subject_id];
            DB::table('period_attendance_sessions')->insert($base + [
                'attendance_date' => $on, 'recorded_by' => $by, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $marks = [];
            if (isset($mine[$i])) {
                $marks[] = [$main->id, ...$mine[$i]];
            }
            if ($other !== null && $i % 4 === 0) {
                $marks[] = [$other->id, AttendanceStatus::Late, null];
            }
            foreach ($marks as [$studentId, $status, $note]) {
                $exists = PeriodAttendance::where('student_id', $studentId)->where('period_id', $entry->period_id)
                    ->whereDate('attendance_date', $on)->exists();
                if (! $exists) {
                    PeriodAttendance::create($base + [
                        'student_id' => $studentId, 'attendance_date' => $on,
                        'status' => $status, 'note' => $note, 'recorded_by' => $by,
                    ]);
                }
            }
        }
    }

    /** Đơn xin nghỉ đủ 4 trạng thái cho HS001, thêm đơn chờ duyệt của bạn cùng lớp cho màn hình GVCN. */
    private function leaveRequests(SchoolClass $class, Student $main, $mates, int $gvcn): void
    {
        $plans = [
            [$main, 3, 4, 'Gia đình có việc ở quê, xin phép cho con nghỉ 2 ngày.', LeaveStatus::Pending, null],
            [$main, -12, -12, 'Con bị sốt, gia đình xin cho con nghỉ một buổi.', LeaveStatus::Approved, 'Đã nhận, em nhớ chép bài bù.'],
            [$main, -30, -28, 'Xin nghỉ đi du lịch cùng gia đình.', LeaveStatus::Rejected, 'Trùng lịch kiểm tra, đề nghị gia đình sắp xếp lại.'],
            [$main, 10, 10, 'Xin nghỉ đi khám mắt định kỳ.', LeaveStatus::Cancelled, null],
        ];
        foreach ($mates->where('id', '!=', $main->id)->take(2)->values() as $i => $mate) {
            $plans[] = [$mate, 1 + $i, 1 + $i, 'Xin phép cho con nghỉ học vì lý do sức khỏe.', LeaveStatus::Pending, null];
        }

        foreach ($plans as [$student, $from, $to, $reason, $status, $note]) {
            $decided = in_array($status, [LeaveStatus::Approved, LeaveStatus::Rejected], true);
            LeaveRequest::firstOrCreate(
                ['student_id' => $student->id, 'reason' => $reason],
                [
                    'school_id' => $class->school_id, 'class_id' => $class->id,
                    'from_date' => today()->addDays($from)->toDateString(), 'to_date' => today()->addDays($to)->toDateString(),
                    'status' => $status, 'requested_by' => $student->parent_user_id,
                    'decided_by' => $decided ? $gvcn : null,
                    'decided_at' => $decided ? today()->addDays(min($from, 0) - 1) : null,
                    'decision_note' => $note,
                ],
            );
        }
    }

    /**
     * Hạnh kiểm, nhận xét chủ nhiệm, nhận xét môn cho mọi học kỳ đã bắt đầu.
     * HS001 đủ hết; trong lớp cứ 5 bạn thì có bạn chưa chốt hoặc chưa đánh giá để GVCN thấy trạng thái dở dang.
     */
    private function conductAndComments(Student $main, $mates, int $gvcn): void
    {
        $levels = [ConductLevel::Tot, ConductLevel::Tot, ConductLevel::Kha, ConductLevel::Dat, ConductLevel::ChuaDat];
        $texts = [
            'Ngoan, có ý thức học tập, tích cực tham gia hoạt động của lớp. Cần mạnh dạn phát biểu hơn.',
            'Chăm chỉ, đoàn kết với bạn bè. Cần chú ý đi học đúng giờ.',
            'Tiếp thu khá nhưng chưa đều, cần dành thêm thời gian ôn bài ở nhà.',
        ];
        $subjectTexts = [
            'TOAN' => 'Nắm chắc kiến thức cơ bản, cần luyện thêm bài vận dụng cao.',
            'VAN' => 'Diễn đạt mạch lạc, nên đọc thêm để mở rộng dẫn chứng.',
            'ANH' => 'Phát âm tốt, cần bổ sung vốn từ và luyện kỹ năng viết.',
            'LY' => 'Hiểu bài nhanh, còn sai sót khi đổi đơn vị.',
            'HOA' => 'Có tiến bộ, cần ôn kỹ phần phương trình phản ứng.',
        ];
        $subjects = Subject::where('school_id', $main->school_id)->whereIn('code', array_keys($subjectTexts))->get();
        $semesters = Semester::where('school_id', $main->school_id)->whereDate('start_date', '<=', today())->get();

        foreach ($semesters as $semester) {
            foreach ($mates as $i => $student) {
                $enrolled = ClassStudent::where('student_id', $student->id)
                    ->where('academic_year_id', $semester->academic_year_id)->exists();
                if (! $enrolled) {
                    continue;
                }
                $key = ['student_id' => $student->id, 'semester_id' => $semester->id];
                $isMain = $student->id === $main->id;

                if ($isMain || $i % 5 !== 4) {
                    ConductRating::firstOrCreate($key, [
                        'school_id' => $student->school_id,
                        'level' => $isMain ? ConductLevel::Tot : $levels[$i % 5],
                        'note' => $isMain ? 'Gương mẫu, giúp đỡ bạn bè.' : null,
                        'rated_by' => $gvcn,
                        'published_at' => $isMain || $i % 5 !== 3 ? now() : null,
                    ]);
                }
                if ($isMain || $i % 3 !== 2) {
                    HomeroomComment::firstOrCreate($key, [
                        'school_id' => $student->school_id, 'content' => $texts[$i % 3], 'written_by' => $gvcn,
                    ]);
                }
            }

            $classId = ClassStudent::where('student_id', $main->id)->where('academic_year_id', $semester->academic_year_id)->value('class_id');
            if ($classId === null) {
                continue;
            }
            foreach ($subjects as $subject) {
                $by = TeachingAssignment::with('teacher')->where('class_id', $classId)
                    ->where('subject_id', $subject->id)->first()?->teacher->user_id;
                if ($by === null) {
                    continue;
                }
                SubjectComment::firstOrCreate(
                    ['student_id' => $main->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id],
                    ['school_id' => $main->school_id, 'content' => $subjectTexts[$subject->code], 'written_by' => $by],
                );
            }
        }
    }

    /** Đánh dấu đã làm: HS001 làm xen kẽ, các bạn khác làm một phần. */
    private function homeworkDone(SchoolClass $class, Student $main, $mates): void
    {
        foreach (Homework::where('class_id', $class->id)->orderBy('due_at')->get()->values() as $h => $homework) {
            foreach ($mates->values() as $i => $student) {
                $done = $student->id === $main->id ? $h % 2 === 0 : ($h + $i) % 3 === 0;
                if ($done) {
                    HomeworkStatus::firstOrCreate(
                        ['homework_id' => $homework->id, 'student_id' => $student->id],
                        ['completed_at' => now()->subDay()],
                    );
                }
            }
        }
    }

    /** Tin nhắn học sinh, phụ huynh gửi GVCN và một câu trả lời. */
    private function messages(SchoolClass $class, Student $main): void
    {
        $gvcn = $class->homeroomTeacher;
        $who = "{$main->full_name} ({$main->student_code})";
        $plans = [
            [$main->user_id, $gvcn->user_id, TeacherReplyController::FROM_STUDENT.$who,
                "Thưa thầy cô, em xin hỏi lịch ôn tập cuối kỳ của lớp ạ.\n— {$main->full_name}"],
            [$main->parent_user_id, $gvcn->user_id, TeacherReplyController::FROM_GUARDIAN.$who,
                "Nhờ thầy cô cho gia đình biết tình hình học tập của cháu dạo này.\n— {$main->parentUser?->full_name}"],
            [$gvcn->user_id, $main->parent_user_id, TeacherReplyController::FROM_TEACHER.$who,
                "Cháu học ổn, gia đình nhắc cháu đi học đúng giờ hơn.\n— {$gvcn->full_name}"],
        ];
        $service = new AnnouncementService();

        foreach ($plans as [$from, $to, $title, $body]) {
            if ($from && $to && ! Announcement::where('created_by', $from)->where('title', $title)->exists()) {
                $service->createForUsers($main->school_id, $from, AnnouncementType::General, $title, $body, null, [$to], $main->id);
            }
        }
    }
}
