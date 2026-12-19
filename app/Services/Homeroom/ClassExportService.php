<?php

namespace App\Services\Homeroom;

/**
 * Dựng các dòng CSV từ ma trận điểm cả lớp (ClassScoreMatrixService::build()). Lớp thuần: không đụng CSDL, không kiểm quyền.
 * Chỉ có điểm đã công bố (ma trận đã lọc). Ô tạm tính thêm dấu *, chống CSV injection bằng safeCell.
 */
final class ClassExportService
{
    /**
     * @param array{subjects: array<int, string>, comment_subjects: array<int, string>, rows: list<array<string, mixed>>} $matrix
     * @param int $subjectId 0 là tất cả môn, khác 0 thì chỉ một môn (id không có trong lớp thì coi như tất cả)
     * @param bool $csvSafe true (CSV) thì chống injection bằng dấu nháy; false (xlsx) trả nguyên văn vì ô xlsx ghi dạng chuỗi
     * @return list<list<string>> dòng đầu là tiêu đề
     */
    public function rows(array $matrix, int $subjectId = 0, bool $csvSafe = true): array
    {
        $subjects = $matrix['subjects'];
        $comments = $matrix['comment_subjects'];

        if ($subjectId !== 0 && (isset($subjects[$subjectId]) || isset($comments[$subjectId]))) {
            $subjects = array_intersect_key($subjects, [$subjectId => true]);
            $comments = array_intersect_key($comments, [$subjectId => true]);
        }

        $header = array_merge(['Mã học sinh', 'Họ và tên'], array_values($subjects), array_values($comments), ['ĐTB chung', 'Xếp loại']);
        $clean = $csvSafe ? $this->safeCell(...) : static fn (string $value): string => $value;
        $lines = [array_map($clean, $header)];

        foreach ($matrix['rows'] as $row) {
            $line = [(string) $row['student']->student_code, (string) $row['student']->full_name];

            foreach (array_keys($subjects) as $id) {
                $cell = $row['cells'][$id] ?? null;
                $line[] = $cell === null ? '' : $this->number($cell['average']).($cell['provisional'] ? '*' : '');
            }

            foreach (array_keys($comments) as $id) {
                $passed = $row['comments'][$id] ?? null;
                $line[] = $passed === null ? 'Chưa có' : ($passed ? 'Đạt' : 'Chưa đạt');
            }

            $line[] = $row['overall'] === null ? '' : $this->number($row['overall']).($row['provisional'] ? '*' : '');
            $line[] = $row['rating'] === null ? 'Chưa xếp loại' : $row['rating']->label().($row['provisional'] ? '*' : '');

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
