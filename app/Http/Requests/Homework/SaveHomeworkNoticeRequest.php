<?php

namespace App\Http\Requests\Homework;

use App\Enums\HomeworkKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm dữ liệu vào khi giáo viên báo lịch (tạo hoặc sửa).
 * Quyền KHÔNG kiểm ở đây: EnsureRole ở route, HomeworkPolicy trong HomeworkNoticeService.
 * Độ dài nội dung, ghi chú, ngày quá khứ, số tiết do HomeworkNoticeService kiểm.
 */
class SaveHomeworkNoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // Chỉ cần khi tạo; khi sửa, lớp và môn giữ nguyên.
            'assignment_id' => $this->isMethod('POST') ? ['required', 'integer'] : ['nullable'],
            'kind' => ['required', Rule::enum(HomeworkKind::class)],
            'content' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'period' => ['nullable', 'integer', 'between:1,30'],
            'note' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'assignment_id.required' => 'Chưa chọn lớp và môn.',
            'assignment_id.integer' => 'Lớp và môn không hợp lệ.',
            'kind.required' => 'Chưa chọn loại.',
            'kind.enum' => 'Loại không hợp lệ.',
            'content.required' => 'Chưa nhập nội dung.',
            'content.string' => 'Nội dung không hợp lệ.',
            'date.required' => 'Chưa chọn ngày.',
            'date.date_format' => 'Ngày không hợp lệ.',
            'period.integer' => 'Tiết không hợp lệ.',
            'period.between' => 'Tiết không hợp lệ.',
            'note.string' => 'Ghi chú không hợp lệ.',
        ];
    }
}