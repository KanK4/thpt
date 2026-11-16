<?php

namespace App\Http\Requests\Scores;

use App\Services\Scores\ScorePublishService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi giáo viên thu hồi công bố một ô điểm: bắt buộc có lý do.
 * Quyền thu hồi KHÔNG kiểm ở đây: ScorePolicy::unpublish trong ScorePublishService.
 */
class UnpublishScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:'.ScorePublishService::REASON_MIN, 'max:'.ScorePublishService::REASON_MAX],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Chưa nhập lý do thu hồi.',
            'reason.string' => 'Lý do không hợp lệ.',
            'reason.min' => 'Lý do phải có ít nhất :min ký tự.',
            'reason.max' => 'Lý do tối đa :max ký tự.',
        ];
    }
}
