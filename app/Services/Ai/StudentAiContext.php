<?php

namespace App\Services\Ai;

use App\Models\Goal;
use App\Models\Student;
use App\Services\Announcements\AnnouncementService;
use App\Services\Dashboard\DashboardService;
use App\Services\Dashboard\SemesterReport;
use App\Services\Dashboard\StudentReportService;
use App\Services\Dashboard\StudentScoreTable;
use App\Services\Dashboard\StudentScoreTableService;
use App\Services\Goals\GoalProgress;
use App\Services\Goals\GoalProgressService;
use App\Services\Homework\HomeworkDay;
use App\Services\Homework\HomeworkService;
use App\Services\Timetable\TimetableLesson;
use App\Services\Timetable\TimetableService;
use App\Support\RoomName;
use Carbon\CarbonInterface;

/**
- Dựng ngữ cảnh học tập (văn bản) gửi cho Trợ lý AI, chỉ từ dữ liệu ĐÃ CÔNG BỐ của chính học sinh:
- tổng quan (DashboardService), bảng điểm mọi học kỳ, mục tiêu mọi học kỳ, thời khóa biểu tuần này và tuần sau,
- lịch bài tập và kiểm tra, thông báo gần đây. Cố ý KHÔNG đưa họ tên, mã học sinh, tên lớp, tên giáo viên
- và ghi chú tự do của tiết học vào ngữ cảnh. Không kiểm quyền: quyền chat do StudentPolicy::chat.
 */
final class StudentAiContext
{
    private const WEEKDAYS = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ nhật'];

    private const PAST_HOMEWORK_DAYS = 10;

    private const ANNOUNCEMENTS = 10;

    private const TEXT_MAX = 160;

    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly ?StudentReportService $reports = null,
        private readonly ?StudentScoreTableService $scoreTables = null,
        private readonly ?TimetableService $timetable = null,
        private readonly ?HomeworkService $homework = null,
        private readonly ?AnnouncementService $announcements = null,
    ) {}

    public function build(Student $student, ?CarbonInterface $today = null): string
    {
        $today ??= now();

        $reports = ($this->reports ?? new StudentReportService())->reports($student);

        $lines = [$this->fromDashboard($this->dashboard->build($student, null, $today))];

        $lines = [
            ...$lines,
            ...$this->section('Bảng điểm chi tiết các học kỳ (điểm đã công bố):', $this->scoreTables($student, $reports)),
            ...$this->section('Mục tiêu của mọi học kỳ:', $this->allGoals($student, $reports)),
            ...$this->section($this->tomorrowTitle($today), $this->tomorrow($student, $today)),
            ...$this->section('Thời khóa biểu tuần này và tuần sau:', $this->weeks($student, $today)),
            ...$this->section('Lịch bài tập và kiểm tra:', $this->homeworkLines($student, $today)),
            ...$this->section('Thông báo gần đây:', $this->announcementLines($student)),
        ];

        return implode("\n", $lines);
    }

    /**
- @param array<string, mixed> $d kết quả DashboardService::build
     */
    public function fromDashboard(array $d): string
    {
        $lines = ['Ngày hôm nay: '.$d['date'].'.'];

        if (! $d['has_data'] || $d['semester'] === null) {
            $lines[] = 'Học sinh chưa có điểm nào được công bố, nên chưa có số liệu điểm.';
        } else {
            $lines[] = 'Học kỳ đang xem: '.$d['semester']['label'].($d['semester']['provisional'] ? ' (có môn tạm tính).' : '.');
            $lines = [...$lines, ...$this->section('Chỉ số chính:', $this->kpis($d['kpis'])),
                ...$this->section('Điểm trung bình qua các học kỳ:', $this->trend($d['trend'])),
                ...$this->section('Môn cần quan tâm:', $this->alerts($d['alerts'])),
            ];
        }

        $lines = [...$lines, ...$this->section('Mục tiêu học kỳ:', $this->goals($d['goals'])),
            ...$this->section('Điểm tổ hợp tham khảo (không phải điểm xét tuyển):', $this->combinations($d['combinations'])),
            ...$this->section('Lịch học hôm nay:', $this->lessons($d['today'])),
        ];

        return implode("\n", $lines);
    }

    // ---------------------------------------------------------------- phần mở rộng (nhóm 2)

    /**
- @param list<SemesterReport> $reports
- @return list<string>
     */
    private function scoreTables(Student $student, array $reports): array
    {
        if ($reports === []) {
            return ['- Chưa có điểm nào được công bố.'];
        }

        $service = $this->scoreTables ?? new StudentScoreTableService($this->reports);
        $lines = [];

        foreach ($reports as $report) {
            $table = $service->build($student, $report->semester);

            if (! $table->hasData()) {
                continue;
            }

            $lines = [...$lines, ...$this->tableLines($report, $table)];
        }

        return $lines === [] ? ['- Chưa có điểm nào được công bố.'] : $lines;
    }

    /** @return list<string> */
    private function tableLines(SemesterReport $report, StudentScoreTable $table): array
    {
        $semester = $report->semester;
        $head = "Học kỳ {$semester->number} · {$semester->academicYear->name}".($table->gradeLevel !== null ? " (lớp {$table->gradeLevel})" : '');
        $overall = $table->overall === null ? 'chưa có' : $this->vn($table->overall).($table->provisional ? ' (có môn tạm tính)' : '');
        $lines = ["* {$head}, ĐTB chung: {$overall}"];

        foreach ($table->scored as $row) {
            $regular = implode(' ', array_map(fn (?string $n): string => $this->cell($n), $row->regular));
            $average = $row->average === null ? 'chưa có' : $this->vn($row->average).($row->provisional ? ' (tạm tính)' : '');
            $lines[] = "- {$row->subjectName}: TX {$regular}; GK {$this->cell($row->midterm)}; CK {$this->cell($row->final)}; ĐTB {$average}";
        }

        foreach ($table->commented as $row) {
            $lines[] = "- {$row->subjectName} (môn nhận xét): ".($row->result?->label() ?? 'chưa có kết quả');
        }

        return $lines;
    }

    /**
- @param list<SemesterReport> $reports
- @return list<string>
     */
    private function allGoals(Student $student, array $reports): array
    {
        $service = new GoalProgressService();
        $lines = [];
        $covered = [];

        foreach ($reports as $report) {
            $covered[] = $report->semester->id;
            $items = $service->forSemester($student, $report);

            if ($items === []) {
                continue;
            }

            $lines[] = "* Học kỳ {$report->semester->number} · {$report->semester->academicYear->name}";
            foreach ($items as $goal) {
                $lines[] = $this->goalLine($goal);
            }
        }

        $others = Goal::query()
            ->where('student_id', $student->id)
            ->where('target_value', '>', 0)
            ->when($covered !== [], fn ($query) => $query->whereNotIn('semester_id', $covered))
            ->with(['semester.academicYear', 'subject:id,name'])
            ->orderBy('semester_id')
            ->get()
            ->groupBy('semester_id');

        foreach ($others as $goals) {
            $semester = $goals->first()->semester;
            $lines[] = "* Học kỳ {$semester->number} · {$semester->academicYear->name} (chưa có điểm đã công bố)";
            foreach ($goals as $goal) {
                $label = $goal->subject?->name ?? 'Điểm trung bình';
                $lines[] = "- {$label}: mục tiêu ".number_format((float) $goal->target_value, 1, ',', '').'.';
            }
        }

        return $lines === [] ? ['- Học sinh chưa đặt mục tiêu nào.'] : $lines;
    }

    private function goalLine(GoalProgress $goal): string
    {
        $current = $goal->current === null ? 'chưa có điểm đã công bố' : $this->vn($goal->current).($goal->provisional ? ' (tạm tính)' : '');
        $status = $goal->reached() ? 'đã đạt' : ($goal->remaining() === null ? 'chưa xác định' : "còn thiếu {$goal->remaining()} điểm");

        return "- {$goal->label}: mục tiêu {$this->vn($goal->target)}, hiện tại {$current}; {$status}.";
    }

    private function tomorrowTitle(CarbonInterface $today): string
    {
        $date = $today->copy()->addDay();

        return 'Lịch học ngày mai ('.self::WEEKDAYS[$date->dayOfWeekIso].' '.$date->format('d/m/Y').'):';
    }

    /** @return list<string> */
    private function tomorrow(Student $student, CarbonInterface $today): array
    {
        $lessons = ($this->timetable ?? new TimetableService())->forDay($student, $today->copy()->addDay());

        if ($lessons === []) {
            return ['- Không có tiết học.'];
        }

        return array_map(fn (TimetableLesson $lesson): string => $this->lessonLine($lesson), $lessons);
    }

    /** @return list<string> */
    private function weeks(Student $student, CarbonInterface $today): array
    {
        $service = $this->timetable ?? new TimetableService();
        $monday = $today->copy()->startOfWeek();
        $lines = [];

        foreach (['Tuần này' => 0, 'Tuần sau' => 7] as $title => $offset) {
            $start = $monday->copy()->addDays($offset);
            $lines[] = "* {$title} ({$start->format('d/m')}–{$start->copy()->addDays(5)->format('d/m')})";
            $any = false;

            for ($i = 0; $i < 6; $i++) {
                $date = $start->copy()->addDays($i);
                $lessons = $service->forDay($student, $date);

                if ($lessons === []) {
                    continue;
                }

                $any = true;
                $lines[] = '  '.self::WEEKDAYS[$date->dayOfWeekIso].' '.$date->format('d/m').':';
                foreach ($lessons as $lesson) {
                    $lines[] = '  '.$this->lessonLine($lesson);
                }
            }

            if (! $any) {
                $lines[] = '- Không có tiết học.';
            }
        }

        return $lines;
    }

    private function lessonLine(TimetableLesson $lesson): string
    {
        $text = "- Tiết {$lesson->periodNumber} ({$lesson->startTime}–{$lesson->endTime}): {$lesson->subjectName}";

        if ($lesson->roomName !== null) {
            $text .= ', '.RoomName::label($lesson->roomName, 'phòng');
        }
        if ($lesson->statusLabel() !== null) {
            $text .= " [{$lesson->statusLabel()}]";
        }

        return $text;
    }

    /** @return list<string> */
    private function homeworkLines(Student $student, CarbonInterface $today): array
    {
        $data = ($this->homework ?? new HomeworkService())->forStudent($student, $today);
        $lines = [];

        if ($data['upcoming'] !== []) {
            $lines[] = '* Sắp tới';
            foreach ($data['upcoming'] as $day) {
                $lines = [...$lines, ...$this->homeworkDay($day)];
            }
        }

        $past = array_slice($data['past'], 0, self::PAST_HOMEWORK_DAYS);
        if ($past !== []) {
            $lines[] = '* Đã qua (mới nhất trước)';
            foreach ($past as $day) {
                $lines = [...$lines, ...$this->homeworkDay($day)];
            }
        }

        return $lines === [] ? ['- Chưa có lịch bài tập hoặc kiểm tra.'] : $lines;
    }

    /** @return list<string> */
    private function homeworkDay(HomeworkDay $day): array
    {
        $lines = [];

        foreach ($day->items as $item) {
            $text = '- '.$day->date->format('d/m/Y').' ('.self::WEEKDAYS[$day->date->dayOfWeekIso].'): '
                .$item->kind->label().' môn '.$item->subjectName;

            if ($item->periodNumber !== null) {
                $text .= ", tiết {$item->periodNumber}";
            }

            $text .= ': '.$item->title;

            if ($item->description !== null && $item->description !== '') {
                $text .= '. Ghi chú: '.$this->short($item->description);
            }

            $lines[] = $text;
        }

        return $lines;
    }

    /** @return list<string> */
    private function announcementLines(Student $student): array
    {
        $user = $student->user;

        if ($user === null) {
            return ['- Chưa có thông báo nào.'];
        }

        $items = ($this->announcements ?? new AnnouncementService())->list($user, self::ANNOUNCEMENTS);

        if ($items === []) {
            return ['- Chưa có thông báo nào.'];
        }

        return array_map(function ($item): string {
            $text = '- '.$item->createdAt->format('d/m/Y').' ['.$item->type->label().'] '.$item->title
                .($item->isRead() ? '' : ' (chưa đọc)');

            if ($item->body !== null && $item->body !== '') {
                $text .= ': '.$this->short($item->body);
            }

            return $text;
        }, $items);
    }

    // ---------------------------------------------------------------- phần có từ trước

    /**
- @param list<string> $items
- @return list<string>
     */
    private function section(string $title, array $items): array
    {
        return ['', $title, ...$items];
    }

    /** @param list<array<string, mixed>> $kpis @return list<string> */
    private function kpis(array $kpis): array
    {
        $items = [];

        foreach ($kpis as $kpi) {
            if ($kpi['value'] !== null) {
                $items[] = "- {$kpi['label']}: {$this->vn($kpi['value'])} ({$kpi['note']})";
            }
        }

        return $items === [] ? ['- Chưa có dữ liệu.'] : $items;
    }

    /** @param array<string, mixed> $trend @return list<string> */
    private function trend(array $trend): array
    {
        $items = [];

        foreach ($trend['values'] as $index => $value) {
            $label = trim(implode(' ', $trend['labels'][$index]));
            $items[] = "- {$label}: ".number_format((float) $value, 1, ',', '');
        }

        return $items === [] ? ['- Chưa có dữ liệu.'] : $items;
    }

    /** @param list<array<string, mixed>> $alerts @return list<string> */
    private function alerts(array $alerts): array
    {
        return $alerts === []
            ? ['- Chưa có môn nào cần quan tâm.']
            : array_map(fn (array $alert): string => "- [{$alert['label']}] {$alert['message']}", $alerts);
    }

    /** @param list<array<string, mixed>> $goals @return list<string> */
    private function goals(array $goals): array
    {
        if ($goals === []) {
            return ['- Học sinh chưa đặt mục tiêu cho học kỳ này.'];
        }

        return array_map(function (array $goal): string {
            $current = $goal['current'] === null ? 'chưa có điểm đã công bố' : $this->vn($goal['current']).($goal['provisional'] ? ' (tạm tính)' : '');
            $status = $goal['reached'] ? 'đã đạt' : ($goal['remaining'] === null ? 'chưa xác định' : "còn thiếu {$goal['remaining']} điểm");

            return "- {$goal['label']}: mục tiêu {$this->vn($goal['target'])}, hiện tại {$current}; {$status}.";
        }, $goals);
    }

    /** @param list<array<string, mixed>> $combinations @return list<string> */
    private function combinations(array $combinations): array
    {
        if ($combinations === []) {
            return ['- Học sinh chưa chọn tổ hợp nào.'];
        }

        return array_map(function (array $combo): string {
            $total = $combo['total'] === null ? 'chưa đủ điểm' : "tổng {$this->vn($combo['total'])} / {$this->vn($combo['max'])}";
            $parts = array_map(fn (array $p): string => "{$p['name']} {$this->vn($p['average'])}", $combo['parts']);
            $text = "- {$combo['code']} ({$combo['name']}, nguồn {$combo['source_label']}): {$total}";

            if ($parts !== []) {
                $text .= '; '.implode(', ', $parts);
            }
            if ($combo['missing'] !== []) {
                $text .= '; thiếu điểm môn: '.implode(', ', $combo['missing']);
            }

            return $text.($combo['provisional'] ? ' (có môn tạm tính).' : '.');
        }, $combinations);
    }

    /** @param list<array<string, mixed>> $lessons @return list<string> */
    private function lessons(array $lessons): array
    {
        if ($lessons === []) {
            return ['- Hôm nay không có tiết học.'];
        }

        return array_map(function (array $lesson): string {
            $text = "- Tiết {$lesson['period']} ({$lesson['start']}–{$lesson['end']}): {$lesson['subject']}";

            if ($lesson['room'] !== null) {
                $text .= ', '.RoomName::label($lesson['room'], 'phòng');
            }
            if ($lesson['status_label'] !== null) {
                $text .= " [{$lesson['status_label']}]";
            }

            return $text;
        }, $lessons);
    }

    private function vn(string $number): string
    {
        return str_replace('.', ',', $number);
    }

    /** Điểm gốc "8.00" -> "8,0", "7.25" -> "7,25"; chưa có thì "—". */
    private function cell(?string $number): string
    {
        if ($number === null) {
            return '—';
        }

        $text = rtrim(number_format((float) $number, 2, ',', ''), '0');

        return str_ends_with($text, ',') ? $text.'0' : $text;
    }

    private function short(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return mb_strimwidth($text, 0, self::TEXT_MAX, '…');
    }
}