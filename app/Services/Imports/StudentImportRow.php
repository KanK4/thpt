<?php

namespace App\Services\Imports;

/**
 * Một dòng học sinh đã chuẩn hóa từ tệp nhập. Chỉ chứa lỗi về ĐỊNH DẠNG của chính dòng đó;
 * lỗi cần đối chiếu CSDL (trùng mã, lớp không tồn tại) do StudentImportValidator (nhóm 2) thêm.
 */
final readonly class StudentImportRow
{
    /**
     * @param int $line số dòng trong tệp (dòng tiêu đề là dòng 1)
     * @param string|null $dateOfBirth dạng Y-m-d, null nếu thiếu hoặc sai
     * @param string|null $gender "Nam" hoặc "Nữ"
     * @param list<string> $errors lỗi định dạng của dòng, rỗng nếu hợp lệ
     */
    public function __construct(
        public int $line,
        public string $studentCode,
        public string $fullName,
        public ?string $dateOfBirth,
        public ?string $gender,
        public ?string $phone,
        public string $className,
        public array $errors = [],
        public ?string $parentName = null,
        public ?string $parentPhone = null,
        public ?string $address = null,
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}