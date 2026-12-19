<?php

namespace App\Services\Subject;

/**
 * Dựng các dòng CSV cho MỘT môn của MỘT lớp từ ma trận điểm cả lớp (ClassScoreMatrixService::build()).
 * Lớp thuần: không đụng CSDL, không kiểm quyền (quyền do route can:view,assignment). Chỉ có điểm đã công bố
 * (ma trận đã lọc). Chỉ xuất đúng môn được truyền vào: không bao giờ xuất môn khác, không có ĐTB chung hay xếp loại
 * (đó là thông tin của giáo viên chủ nhiệm). Ô tạm tính thêm dấu *, chống CSV injection bằng safeCell.
 */
final class SubjectExportService
{
    /**
     * @param array{subjects: array<int, string>, comment_subjects: array<int, string>, rows: list<array<string, mixed>>} $matrix
     * @param int $subjectId môn của phân công
     * @param bool $commented true nếu là môn nhận xét (Đạt, Chưa đạt, Chưa có)
     * @return list<list<string>> dòng đầu là tiêu đề
     */
    public function rows(array $matrix, int $subjectId, bool $commented): array
    {
        $clean = $this->safeCell(...);

        $header = $commented
            ? ['Mã học sinh', 'Họ và tên', 'Kết quả']
            : ['Mã học sinh', 'Họ và tên', 'ĐTB môn', 'Ghi chú'];

        $lines = [array_map($clean, $header)];

        foreach ($matrix['rows'] as $row) {
            $line = [(string) $row['student']->student_code, (string) $row['student']->full_name];

            if ($commented) {
                $passed = $row['comments'][$subjectId] ?? null;
                $line[] = $passed === null ? 'Chưa có' : ($passed ? 'Đạt' : 'Chưa đạt');
            } else {
                $cell = $row['cells'][$subjectId] ?? null;

                if ($cell === null) {
                    $line[] = '';
                    $line[] = 'Chưa có điểm';
                } else {
                    $line[] = $this->number((string) $cell['average']).($cell['provisional'] ? '*' : '');
                    $line[] = $cell['below'] ? 'Dưới mức đạt' : '';
                }
            }

            $lines[] = array_map($clean, $line);
        }

        return $lines;
    }

    /** Chống CSV injection: ô bắt đầu bằng = + - @ hoặc tab, xuống dòng thì thêm dấu nháy đơn phía trước. */
    public function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    private function number(string $value): string
    {
        return str_replace('.', ',', $value);
    }
}
