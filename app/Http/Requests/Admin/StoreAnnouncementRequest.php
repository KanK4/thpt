<?php

namespace App\Http\Requests\Admin;

use App\Services\Announcements\AdminAnnouncementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Quyền kiểm ở EnsureRole (route) và SchoolPolicy::sendAnnouncements (AdminAnnouncementService). */
class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'audience' => ['required', 'string', Rule::in(AdminAnnouncementService::audiences())],
            'class_id' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('audience'), AdminAnnouncementService::CLASS_AUDIENCES, true)),
                'nullable',
                'integer',
            ],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'audience.required' => 'Hãy chọn nhóm nhận thông báo.',
            'audience.in' => 'Nhóm nhận thông báo không hợp lệ.',
            'class_id.required' => 'Hãy chọn lớp nhận thông báo.',
            'title.required' => 'Hãy nhập tiêu đề.',
            'title.max' => 'Tiêu đề tối đa 200 ký tự.',
            'body.required' => 'Hãy nhập nội dung.',
            'body.max' => 'Nội dung tối đa 2000 ký tự.',
        ];
    }
}
