<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm dữ liệu vào khi học sinh gửi một tin cho Trợ lý AI.
 * Quyền KHÔNG kiểm ở đây: EnsureRole và can:chat,student ở route, StudentPolicy::chat trong AiChatService.
 * Độ dài tin, công tắc bật/tắt, giới hạn ngày do AiChatService kiểm.
 */
class SendAiMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string'],
            'conversation_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'message.required' => 'Chưa nhập nội dung câu hỏi.',
            'message.string' => 'Câu hỏi không hợp lệ.',
            'conversation_id.integer' => 'Cuộc trò chuyện không hợp lệ.',
        ];
    }
}