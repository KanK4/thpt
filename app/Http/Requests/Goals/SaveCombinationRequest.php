<?php

namespace App\Http\Requests\Goals;

use App\Enums\ScoreSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm dữ liệu vào khi học sinh chọn tổ hợp xét tuyển hoặc đổi nguồn điểm.
 * Quyền KHÔNG kiểm ở đây: EnsureRole và can:manage,student ở route, StudentPolicy::manage trong CombinationChoiceService.
 * Giới hạn số tổ hợp do CombinationChoiceService kiểm.
 */
class SaveCombinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'combination_id' => ['required', 'integer', 'exists:combinations,id'],
            'score_source' => ['required', Rule::enum(ScoreSource::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'combination_id.required' => 'Chưa chọn tổ hợp.',
            'combination_id.integer' => 'Tổ hợp không hợp lệ.',
            'combination_id.exists' => 'Tổ hợp không tồn tại.',
            'score_source.required' => 'Chưa chọn nguồn điểm.',
            'score_source.enum' => 'Nguồn điểm không hợp lệ.',
        ];
    }
}