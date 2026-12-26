<?php

namespace App\Services\Homeroom;

use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\CarbonInterface;

/**
 * Danh sách liên lạc phụ huynh của lớp chủ nhiệm. Chỉ đọc, KHÔNG kiểm quyền (quyền do route can:manageHomeroom,schoolClass).
 * Hệ thống chưa lưu số điện thoại phụ huynh: cột SĐT là của HỌC SINH (students.phone). Không bao giờ có mật khẩu.
 * Chỉ gồm học sinh đang học lớp (không gồm em đã rời lớp).
 */
final class ParentContactService
{
    public function __construct(private readonly ?HomeroomClassService $homeroom = null) {}

    /**
     * @return array{
     *     rows: list<array{student: Student, parent_name: ?string, parent_username: ?string, parent_active: bool, phone: ?string, last_login: ?CarbonInterface}>,
     *     summary: array{total: int, with_account: int, without_account: int, never_logged: int}
     * }
     */
    public function forClass(SchoolClass $class): array
    {
        $students = ($this->homeroom ?? new HomeroomClassService())->studentsOf($class);
        $students->load('parentUser:id,full_name,username,is_active,last_login_at');

        $rows = [];
        $with = 0;
        $never = 0;

        foreach ($students as $student) {
            $parent = $student->parentUser;

            if ($parent !== null) {
                $with++;
                $never += $parent->last_login_at === null ? 1 : 0;
            }

            $phone = trim((string) $student->phone);

            $parentPhone = trim((string) $student->parent_phone);

            $rows[] = [
                'student' => $student,
                'parent_name' => $parent?->full_name,
                'parent_username' => $parent?->username,
                'parent_active' => $parent?->is_active ?? false,
                'phone' => $phone === '' ? null : $phone,
                'parent_phone' => $parentPhone === '' ? null : $parentPhone,
                'last_login' => $parent?->last_login_at,
            ];
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'with_account' => $with,
                'without_account' => count($rows) - $with,
                'never_logged' => $never,
            ],
        ];
    }

    /**
     * Dòng CSV (dòng đầu là tiêu đề). Chống CSV injection bằng safeCell.
     *
     * @param list<array<string, mixed>> $rows kết quả của forClass()['rows']
     * @return list<list<string>>
     */
    public function csvRows(array $rows): array
    {
        $clean = $this->safeCell(...);
        $lines = [array_map($clean, [
            'Mã học sinh', 'Họ và tên học sinh', 'Họ tên phụ huynh', 'Tài khoản phụ huynh',
            'SĐT liên hệ (của học sinh)', 'Đăng nhập gần nhất', 'Ghi chú', 'SĐT phụ huynh',
        ])];

        foreach ($rows as $row) {
            $note = '';

            if ($row['parent_username'] === null) {
                $note = 'Chưa có tài khoản phụ huynh';
            } elseif ($row['last_login'] === null) {
                $note = 'Phụ huynh chưa đăng nhập lần nào';
            } elseif (! $row['parent_active']) {
                $note = 'Tài khoản phụ huynh đang bị khóa';
            }

            $lines[] = array_map($clean, [
                (string) $row['student']->student_code,
                (string) $row['student']->full_name,
                (string) ($row['parent_name'] ?? ''),
                (string) ($row['parent_username'] ?? ''),
                (string) ($row['phone'] ?? ''),
                $row['last_login'] === null ? '' : $row['last_login']->format('d/m/Y H:i'),
                $note,
                (string) ($row['parent_phone'] ?? ''),
            ]);
        }

        return $lines;
    }

    /** Chống CSV injection: ô bắt đầu bằng = + - @ hoặc tab, xuống dòng thì thêm dấu nháy đơn phía trước. */
    public function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
