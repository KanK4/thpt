<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm tệp CSV admin tải lên (loại tệp và dung lượng). Quyền KHÔNG kiểm ở đây:
 * EnsureRole ở route và SchoolPolicy::importStudents trong controller.
 */
class UploadStudentImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:'.(int) config('import.students.max_file_kb')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Chưa chọn tệp.',
            'file.file' => 'Tệp tải lên không hợp lệ.',
            'file.mimes' => 'Chỉ nhận tệp Excel (.xlsx) hoặc CSV (.csv, .txt).',
            'file.max' => 'Tệp quá lớn (tối đa :max KB).',
            'file.uploaded' => 'Không tải được tệp lên (có thể tệp quá lớn).',
        ];
    }
}