<?php

namespace App\Services\Ai;

use App\Models\Student;
use App\Services\Dashboard\DashboardService;
use Carbon\CarbonInterface;

/**
 * Dựng ngữ cảnh học tập (văn bản) gửi cho Trợ lý AI từ dữ liệu của DashboardService,
 * nên chỉ có điểm ĐÃ CÔNG BỐ. Cố ý KHÔNG đưa họ tên, mã học sinh, tên lớp, tên giáo viên
 * và ghi chú tự do của tiết học vào ngữ cảnh. Không kiểm quyền: quyền chat do StudentPolicy::chat.
 */
final class StudentAiContext
{
    public function __construct(
        private readonly DashboardService $dashboard,
    ) {}

    public function build(Student $student, ?CarbonInterface $today = null): string
    {
        return $this->fromDashboard($this->dashboard->build($student, null, $today));
    }

    /**
     * @param array<string, mixed> $d kết quả DashboardService::build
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

    /**
     * @param list<string> $items
     * @return list<string>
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
                $text .= ", phòng {$lesson['room']}";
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
}