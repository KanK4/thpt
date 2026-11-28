<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi quản trị bật hoặc tắt Trợ lý AI của trường.
 * Quyền KHÔNG kiểm ở đây: EnsureRole ở route và SchoolPolicy::manageAi trong AiToggleService.
 */
class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'enabled.required' => 'Chưa chọn bật hay tắt.',
            'enabled.boolean' => 'Giá trị bật hoặc tắt không hợp lệ.',
        ];
    }
}