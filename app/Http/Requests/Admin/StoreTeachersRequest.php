<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Danh sách giáo viên cần thêm (một hoặc nhiều dòng). Dòng bỏ trống hoàn toàn bị bỏ qua.
 * Quyền KHÔNG kiểm ở đây: EnsureRole ở route và SchoolPolicy::manageAccounts trong AccountService.
 */
class StoreTeachersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('teachers');

        if (! is_array($rows)) {
            return;
        }

        $rows = array_filter($rows, static function ($row): bool {
            return is_array($row) && trim(implode('', array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $row))) !== '';
        });

        $this->merge(['teachers' => $rows]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'teachers' => ['required', 'array', 'min:1', 'max:100'],
            'teachers.*.teacher_code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', 'distinct:ignore_case'],
            'teachers.*.full_name' => ['required', 'string', 'max:150'],
            'teachers.*.subject_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('subjects', 'id')->where('school_id', $this->user()->school_id)],
            'teachers.*.phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+().\s-]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'teachers.required' => 'Hãy nhập ít nhất một giáo viên.',
            'teachers.max' => 'Mỗi lần chỉ thêm tối đa 100 giáo viên.',
            'teachers.*.teacher_code.required' => 'Dòng :position: chưa nhập mã giáo viên.',
            'teachers.*.teacher_code.regex' => 'Dòng :position: mã giáo viên chỉ gồm chữ không dấu, số và . _ -',
            'teachers.*.teacher_code.max' => 'Dòng :position: mã giáo viên tối đa 30 ký tự.',
            'teachers.*.teacher_code.distinct' => 'Dòng :position: mã giáo viên bị trùng trong danh sách.',
            'teachers.*.full_name.required' => 'Dòng :position: chưa nhập họ tên.',
            'teachers.*.full_name.max' => 'Dòng :position: họ tên tối đa 150 ký tự.',
            'teachers.*.phone.regex' => 'Dòng :position: số điện thoại không hợp lệ.',
            'teachers.*.phone.max' => 'Dòng :position: số điện thoại tối đa 20 ký tự.',
        ];
    }
}
