<?php

namespace App\Http\Requests\Goals;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi học sinh đặt mục tiêu học kỳ.
 * Quyền KHÔNG kiểm ở đây: EnsureRole và can:manage,student ở route, StudentPolicy::manage trong GoalService.
 * Khoảng cho phép (1,0 đến 10,0), học kỳ, môn do GoalService kiểm.
 */
class SaveGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Giao diện dùng dấu phẩy (8,5): đổi sang dấu chấm trước khi kiểm. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('target_value');

        if (is_string($value)) {
            $this->merge(['target_value' => str_replace(',', '.', trim($value))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'target_value' => ['required', 'numeric', 'decimal:0,1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'semester_id.required' => 'Chưa chọn học kỳ.',
            'semester_id.integer' => 'Học kỳ không hợp lệ.',
            'semester_id.exists' => 'Học kỳ không tồn tại.',
            'subject_id.integer' => 'Môn học không hợp lệ.',
            'subject_id.exists' => 'Môn học không tồn tại.',
            'target_value.required' => 'Chưa nhập mục tiêu.',
            'target_value.numeric' => 'Mục tiêu phải là một số.',
            'target_value.decimal' => 'Mục tiêu chỉ được có tối đa 1 chữ số thập phân.',
        ];
    }
}