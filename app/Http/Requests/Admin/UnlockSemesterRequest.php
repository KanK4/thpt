<?php

namespace App\Http\Requests\Admin;

use App\Services\Scores\ScorePublishService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi quản trị mở khóa điểm học kỳ: bắt buộc có lý do.
 * Quyền mở khóa KHÔNG kiểm ở đây: EnsureRole và can:unlock,semester ở route, SemesterPolicy trong SemesterLockService.
 */
class UnlockSemesterRequest extends FormRequest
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
            'reason.required' => 'Chưa nhập lý do mở khóa.',
            'reason.string' => 'Lý do không hợp lệ.',
            'reason.min' => 'Lý do phải có ít nhất :min ký tự.',
            'reason.max' => 'Lý do tối đa :max ký tự.',
        ];
    }
}
