<?php

namespace App\Services\Imports;

/**
 * Kết quả một lần nhập danh sách học sinh. Mật khẩu chỉ tồn tại ở đây (dạng chữ thường để hiện một lần);
 * trong CSDL chỉ có bản băm.
 */
final readonly class StudentImportResult
{
    /**
     * @param list<array{student_code: string, full_name: string, class_name: string, student_username: string, student_password: string, parent_username: string, parent_password: string}> $credentials
     */
    public function __construct(
        public array $credentials,
    ) {}

    public function created(): int
    {
        return count($this->credentials);
    }
}