<?php

namespace App\Services\Imports;

/**
 * Kết quả kiểm tra một tệp nhập danh sách học sinh (chưa ghi gì vào CSDL).
 * Lỗi của một dòng gồm lỗi định dạng (từ StudentImportParser) và lỗi đối chiếu CSDL (từ StudentImportValidator).
 */
final readonly class StudentImportReport
{
    /**
     * @param list<StudentImportRow> $rows các dòng dữ liệu theo thứ tự trong tệp
     * @param array<int, list<string>> $errors số dòng => các lỗi; chỉ có dòng nào có lỗi
     * @param array<int, int> $classIds số dòng => id lớp trong năm học hiện tại; chỉ có dòng nào tìm thấy lớp
     */
    public function __construct(
        public int $academicYearId,
        public array $rows,
        public array $errors,
        public array $classIds,
    ) {}

    public function total(): int
    {
        return count($this->rows);
    }

    public function invalidCount(): int
    {
        return count($this->errors);
    }

    public function validCount(): int
    {
        return $this->total() - $this->invalidCount();
    }

    /** Chỉ cho ghi khi có ít nhất một dòng và không dòng nào lỗi. */
    public function isValid(): bool
    {
        return $this->rows !== [] && $this->errors === [];
    }

    /** @return list<string> */
    public function errorsFor(int $line): array
    {
        return $this->errors[$line] ?? [];
    }

    public function classIdFor(int $line): ?int
    {
        return $this->classIds[$line] ?? null;
    }
}