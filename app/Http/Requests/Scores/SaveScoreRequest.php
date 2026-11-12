<?php

namespace App\Http\Requests\Scores;

use App\Enums\ScoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kiểm dữ liệu vào khi giáo viên lưu một ô điểm.
 * Quyền nhập điểm KHÔNG kiểm ở đây: EnsureRole ở route và ScorePolicy trong ScoreEntryService.
 */
class SaveScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Giao diện dùng dấu phẩy (8,5): đổi sang dấu chấm trước khi kiểm. */
    protected function prepareForValidation(): void
    {
        $value = $this->input('value');

        if (is_string($value)) {
            $this->merge(['value' => str_replace(',', '.', trim($value))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $min = config('grading.scale.min');
        $max = config('grading.scale.max');

        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'type' => ['required', Rule::enum(ScoreType::class)],
            'seq' => ['required', 'integer', 'between:1,255'],
            'value' => ['required', 'numeric', "between:{$min},{$max}", 'decimal:0,1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Chưa chọn học sinh.',
            'student_id.integer' => 'Học sinh không hợp lệ.',
            'student_id.exists' => 'Học sinh không tồn tại.',
            'subject_id.required' => 'Chưa chọn môn học.',
            'subject_id.integer' => 'Môn học không hợp lệ.',
            'subject_id.exists' => 'Môn học không tồn tại.',
            'semester_id.required' => 'Chưa chọn học kỳ.',
            'semester_id.integer' => 'Học kỳ không hợp lệ.',
            'semester_id.exists' => 'Học kỳ không tồn tại.',
            'type.required' => 'Chưa chọn loại điểm.',
            'type.enum' => 'Loại điểm không hợp lệ.',
            'seq.required' => 'Chưa chọn cột điểm.',
            'seq.integer' => 'Cột điểm không hợp lệ.',
            'seq.between' => 'Cột điểm không hợp lệ.',
            'value.required' => 'Chưa nhập điểm.',
            'value.numeric' => 'Điểm phải là một số.',
            'value.between' => 'Điểm phải từ :min đến :max.',
            'value.decimal' => 'Điểm chỉ được có tối đa 1 chữ số thập phân.',
        ];
    }
}