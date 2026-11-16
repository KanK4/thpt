<?php

namespace App\Http\Requests\Scores;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi giáo viên công bố điểm nháp của một phân công trong một học kỳ.
 * Quyền công bố KHÔNG kiểm ở đây: EnsureRole và can:view,assignment ở route, ScorePolicy::publish trong ScorePublishService.
 */
class PublishScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'semester_id.required' => 'Chưa chọn học kỳ.',
            'semester_id.integer' => 'Học kỳ không hợp lệ.',
            'semester_id.exists' => 'Học kỳ không tồn tại.',
        ];
    }
}
