<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Thêm một học sinh hoặc sửa thông tin. Mã học sinh và lớp chỉ nhận khi thêm mới
 * (mã gắn với tên đăng nhập, đổi lớp làm ở trang "Lớp và phân công").
 * Quyền KHÔNG kiểm ở đây: EnsureRole ở route và SchoolPolicy trong dịch vụ.
 */
class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('full_name'))) {
            $this->merge(['full_name' => trim((string) preg_replace('/\s+/u', ' ', $this->input('full_name')))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['nullable', 'in:Nam,Nữ'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+ .\-]{8,20}$/'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'regex:/^[0-9+ .\-]{8,20}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->routeIs('admin.students.manage.store')) {
            $rules['student_code'] = ['required', 'string', 'regex:/^[A-Za-z0-9]{1,30}$/'];
            $rules['class_id'] = ['required', 'integer'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'student_code.required' => 'Chưa nhập mã học sinh.',
            'student_code.regex' => 'Mã học sinh chỉ gồm chữ và số, tối đa 30 ký tự.',
            'full_name.required' => 'Chưa nhập họ tên.',
            'full_name.max' => 'Họ tên tối đa 150 ký tự.',
            'date_of_birth.required' => 'Chưa nhập ngày sinh.',
            'date_of_birth.date_format' => 'Ngày sinh không hợp lệ.',
            'date_of_birth.before_or_equal' => 'Ngày sinh không được ở tương lai.',
            'gender.in' => 'Giới tính phải là Nam hoặc Nữ.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'parent_phone.regex' => 'Số điện thoại phụ huynh không hợp lệ.',
            'class_id.required' => 'Chưa chọn lớp.',
        ];
    }
}
