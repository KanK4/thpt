<?php

namespace App\Services\Dashboard;

/**
 * DỮ LIỆU MẪU TẠM cho trang Tổng quan của học sinh.
 * Ở giai đoạn 5 sẽ thay bằng DashboardService gọi các module thật
 * (điểm, phân tích, thời khóa biểu, mục tiêu...). Không tính điểm ở đây.
 */
class DemoDashboardData
{
    public function get(): array
    {
        $parts = [['Toán', 8.4], ['Vật lí', 7.6], ['Hóa học', 7.8]];

        return [
            'student' => ['name' => 'Nguyễn Văn A', 'code' => 'HS001', 'class' => '12A1', 'initials' => 'NA'],
            'date' => 'Thứ Tư, 14/10/2026',
            'notifications' => 3,
            'good_score' => 8.0, // dưới ngưỡng này thanh điểm tổ hợp màu cam
            'filters' => [
                'year' => ['label' => 'Năm học', 'options' => ['2026 - 2027', '2025 - 2026']],
                'term' => ['label' => 'Học kỳ', 'options' => ['Học kỳ 1', 'Học kỳ 2']],
            ],
            'kpis' => [
                ['label' => 'Điểm trung bình', 'value' => 8.1, 'icon' => 'chart', 'tile' => '', 'dir' => 'up', 'note' => 'Tăng 0,2 so với học kỳ trước'],
                ['label' => 'Môn cao nhất', 'value' => 8.6, 'icon' => 'trophy', 'tile' => 't-ok', 'dir' => 'up', 'note' => 'Tiếng Anh · tăng 0,4'],
                ['label' => 'Môn thấp nhất', 'value' => 7.6, 'icon' => 'warn', 'tile' => 't-am', 'dir' => 'down', 'note' => 'Vật lí · giảm 0,6'],
            ],
            'trend' => [
                'labels' => [['HK1', 'Lớp 10'], ['HK2', 'Lớp 10'], ['HK1', 'Lớp 11'], ['HK2', 'Lớp 11'], ['HK1', 'Lớp 12*']],
                'values' => [7.4, 7.8, 8.0, 7.9, 8.1],
                'goal' => 8.5,
            ],
            'lessons' => [
                ['Tiết 1–2', 'Toán', 'Phòng A201'],
                ['Tiết 3', 'Vật lí', 'Phòng B102'],
                ['Tiết 4', 'Tiếng Anh', 'Phòng A305'],
            ],
            'alerts' => [
                ['type' => 'warn', 'icon' => 'warn', 'title' => 'Cần chú ý', 'text' => 'Vật lí giảm 0,6 điểm so với học kỳ trước.', 'aria' => 'Xem chi tiết: Vật lí giảm 0,6 điểm'],
                ['type' => 'goal', 'icon' => 'info', 'title' => 'Dưới mục tiêu', 'text' => 'Hóa học 7,8, mục tiêu là 8,0.', 'aria' => 'Xem chi tiết: Hóa học dưới mục tiêu'],
            ],
            'goal' => ['current' => 8.1, 'target' => 8.5, 'percent' => 95, 'missing' => 0.4],
            'combo' => ['code' => 'A00', 'max' => 30, 'total' => array_sum(array_column($parts, 1)), 'parts' => $parts],
        ];
    }
}
