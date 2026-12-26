<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Accounts\AccountService;
use App\Services\Imports\ImportTemplateBuilder;
use App\Services\Imports\SpreadsheetCsvConverter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nhập giáo viên từ Excel/CSV: tải lên, xem trước, xác nhận. Sai một dòng thì không tạo dòng nào. */
final class TeacherImportController extends Controller
{
    private const KEY = 'teacher_import_csv';

    private const COLUMNS = [
        'teacher_code' => 'Mã giáo viên', 'full_name' => 'Họ tên', 'subject' => 'Môn học', 'date_of_birth' => 'Ngày sinh',
        'gender' => 'Giới tính', 'phone' => 'Số điện thoại', 'address' => 'Địa chỉ',
    ];

    public function create(Request $request): View
    {
        $this->school($request);

        return view('admin.teachers.import', ['rows' => null]);
    }

    public function store(Request $request, SpreadsheetCsvConverter $converter): RedirectResponse
    {
        $school = $this->school($request);
        $request->validate(['file' => ['required', 'file', 'extensions:csv,xlsx', 'max:2048']], [
            'file.required' => 'Hãy chọn tệp.', 'file.extensions' => 'Chỉ nhận tệp .xlsx hoặc .csv.', 'file.max' => 'Tệp tối đa 2 MB.',
        ]);

        $content = $converter->contentOf($request->file('file'), 100);
        $this->rows($school, $content); // tệp hỏng hoặc thiếu cột thì báo lỗi ngay
        $request->session()->put(self::KEY, $content);

        return redirect()->route('admin.teacher-import.preview');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $school = $this->school($request);
        $content = $request->session()->get(self::KEY);

        if (! is_string($content)) {
            return redirect()->route('admin.teacher-import.create');
        }

        return view('admin.teachers.import', ['rows' => $this->rows($school, $content)]);
    }

    public function confirm(Request $request, AccountService $accounts): RedirectResponse
    {
        $school = $this->school($request);
        $content = $request->session()->get(self::KEY);

        if (! is_string($content)) {
            return redirect()->route('admin.teacher-import.create');
        }

        $rows = $this->rows($school, $content);
        if (array_filter(array_column($rows, 'errors')) !== []) {
            return redirect()->route('admin.teacher-import.preview');
        }

        @set_time_limit(300);
        $credentials = $accounts->createTeachers($request->user(), $school, $rows);
        $request->session()->forget(self::KEY);

        return redirect()->route('admin.teacher-import.create')
            ->with('status', 'Đã nhập '.count($credentials).' giáo viên.')
            ->with('credentials', $credentials);
    }

    public function template(Request $request, ImportTemplateBuilder $builder): StreamedResponse
    {
        $book = $builder->teachers($this->school($request));

        return response()->streamDownload(fn () => $builder->write($book), 'mau-danh-sach-giao-vien.xlsx');
    }

    private function school(Request $request): School
    {
        $school = $request->user()->school;
        Gate::authorize('manageAccounts', $school);

        return $school;
    }

    /** @return list<array<string, mixed>> mỗi dòng kèm số dòng và danh sách lỗi */
    private function rows(School $school, string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $this->fail('Tệp CSV phải lưu dạng "CSV UTF-8".');
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $first = strtok($content, "\n") ?: '';
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : (str_contains($first, "\t") ? "\t" : ',');
        $lower = fn ($v): string => mb_strtolower(trim((string) $v));

        $header = array_map($lower, fgetcsv($stream, null, $sep, '"', '') ?: []);
        $map = [];
        foreach (self::COLUMNS as $field => $title) {
            $at = array_search($lower($title), $header, true);
            if ($at === false) {
                $this->fail("Tệp thiếu cột \"{$title}\". Hãy dùng tệp mẫu.");
            }
            $map[$field] = $at;
        }

        // Môn học ghi theo tên hoặc mã môn.
        $subjects = [];
        foreach (Subject::query()->where('school_id', $school->id)->get() as $s) {
            $subjects[$lower($s->code)] = $subjects[$lower($s->name)] = $s;
        }
        $taken = Teacher::query()->where('school_id', $school->id)->pluck('teacher_code')->map($lower)->flip();

        $rows = [];
        $seen = [];
        for ($line = 2; ($cells = fgetcsv($stream, null, $sep, '"', '')) !== false; $line++) {
            if (trim(implode('', $cells)) === '') {
                continue;
            }
            $row = array_map(fn ($at) => trim((string) ($cells[$at] ?? '')), $map);
            $errors = [];
            $code = $row['teacher_code'];
            $key = $lower($code);

            if (! preg_match('/^[A-Za-z0-9._-]{1,30}$/', $code)) {
                $errors[] = 'Mã giáo viên bắt buộc, chỉ gồm chữ không dấu, số và . _ - (tối đa 30).';
            } elseif (isset($seen[$key])) {
                $errors[] = 'Mã giáo viên bị trùng trong tệp.';
            } elseif (isset($taken[$key]) || User::query()->where('username', 'GV'.$code)->exists()) {
                $errors[] = 'Mã giáo viên hoặc tên đăng nhập đã tồn tại.';
            }
            $seen[$key] = true;

            if ($row['full_name'] === '' || mb_strlen($row['full_name']) > 150) {
                $errors[] = 'Họ tên bắt buộc, tối đa 150 ký tự.';
            }
            $subject = $subjects[$lower($row['subject'])] ?? null;
            if ($subject === null) {
                $errors[] = $row['subject'] === '' ? 'Chưa nhập môn học.' : 'Môn học không có trong danh mục của trường.';
            }
            $date = $this->date($row['date_of_birth']);
            if ($date === false) {
                $errors[] = 'Ngày sinh ghi dạng ngày/tháng/năm, ví dụ 05/09/1985.';
            }
            if (! in_array($row['gender'], ['', 'Nam', 'Nữ'], true)) {
                $errors[] = 'Giới tính chỉ ghi Nam, Nữ hoặc để trống.';
            }
            if ($row['phone'] !== '' && ! preg_match('/^[0-9+().\s-]{1,20}$/', $row['phone'])) {
                $errors[] = 'Số điện thoại không hợp lệ.';
            }
            if (mb_strlen($row['address']) > 255) {
                $errors[] = 'Địa chỉ tối đa 255 ký tự.';
            }

            $rows[] = [
                'line' => $line, 'errors' => $errors, 'subject_id' => $subject?->id, 'subject' => $subject?->name ?? $row['subject'],
                'date_of_birth' => $date ?: null, 'gender' => $row['gender'] ?: null, 'address' => $row['address'] ?: null,
            ] + $row;
        }
        fclose($stream);

        if ($rows === [] || count($rows) > 100) {
            $this->fail('Tệp phải có từ 1 đến 100 giáo viên.');
        }

        return $rows;
    }

    /** null: để trống; false: sai; chuỗi: Y-m-d. */
    private function date(string $value): string|false|null
    {
        if ($value === '') {
            return null;
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $value, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return false;
        }
        $date = sprintf('%04d-%02d-%02d', $y, $mo, $d);

        return checkdate($mo, $d, $y) && $date < now()->toDateString() ? $date : false;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
