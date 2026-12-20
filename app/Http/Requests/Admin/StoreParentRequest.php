<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Quyền kiểm ở EnsureRole (route) và SchoolPolicy::manageAccounts (AccountService). */
class StoreParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'student_code' => ['required', 'string', 'max:30'],
            'full_name' => ['nullable', 'string', 'max:140'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'student_code.required' => 'Hãy nhập mã học sinh.',
            'student_code.max' => 'Mã học sinh tối đa 30 ký tự.',
            'full_name.max' => 'Họ tên phụ huynh tối đa 140 ký tự.',
        ];
    }
}
