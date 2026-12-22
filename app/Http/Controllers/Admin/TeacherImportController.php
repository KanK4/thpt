<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeachersRequest;
use App\Services\Accounts\AccountService;
use App\Services\Imports\SpreadsheetCsvConverter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Nhập giáo viên từ Excel/CSV. Sai một dòng thì không tạo dòng nào. */
final class TeacherImportController extends Controller
{
    private const COLUMNS = [
        'teacher_code' => 'Mã giáo viên', 'full_name' => 'Họ tên', 'date_of_birth' => 'Ngày sinh',
        'gender' => 'Giới tính', 'phone' => 'Số điện thoại', 'address' => 'Địa chỉ',
    ];

    public function store(Request $request, SpreadsheetCsvConverter $converter, AccountService $accounts): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:csv,xlsx', 'max:2048']], [
            'file.required' => 'Hãy chọn tệp.', 'file.extensions' => 'Chỉ nhận tệp .xlsx hoặc .csv.', 'file.max' => 'Tệp tối đa 2 MB.',
        ]);

        $rows = $this->rows($converter->contentOf($request->file('file'), 100));
        $form = new StoreTeachersRequest;
        $data = Validator::make(['teachers' => $rows], $form->rules(), $form->messages())->validate();

        $credentials = $accounts->createTeachers($request->user(), $request->user()->school, $data['teachers']);

        return redirect()->route('admin.teachers.index')
            ->with('status', 'Đã nhập '.count($credentials).' giáo viên.')
            ->with('credentials', $credentials);
    }

    public function template(): StreamedResponse
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Giáo viên');
        $sheet->getStyle('A:F')->getNumberFormat()->setFormatCode('@');
        foreach (array_values(self::COLUMNS) as $i => $title) {
            $sheet->setCellValueExplicit([$i + 1, 1], $title, DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth($i === 5 ? 36 : 20);
        }
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'mau-danh-sach-giao-vien.xlsx');
    }

    /** @return array<int, array<string, ?string>> khóa là số dòng trong tệp trừ 2 */
    private function rows(string $content): array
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

        $header = array_map(fn ($v) => mb_strtolower(trim((string) $v)), fgetcsv($stream, null, $sep, '"', '') ?: []);
        $map = [];
        foreach (self::COLUMNS as $field => $title) {
            $at = array_search(mb_strtolower($title), $header, true);
            if ($at === false) {
                $this->fail("Tệp thiếu cột \"{$title}\". Hãy dùng tệp mẫu.");
            }
            $map[$field] = $at;
        }

        $rows = [];
        for ($line = 0; ($cells = fgetcsv($stream, null, $sep, '"', '')) !== false; $line++) {
            if (trim(implode('', $cells)) === '') {
                continue;
            }
            $row = array_map(fn ($at) => trim((string) ($cells[$at] ?? '')) ?: null, $map);
            $row['date_of_birth'] = $this->date($row['date_of_birth'], $line + 2);
            if ($row['gender'] !== null && ! in_array($row['gender'], ['Nam', 'Nữ'], true)) {
                $this->fail('Dòng '.($line + 2).': giới tính chỉ ghi Nam, Nữ hoặc để trống.');
            }
            if (mb_strlen((string) $row['address']) > 255) {
                $this->fail('Dòng '.($line + 2).': địa chỉ tối đa 255 ký tự.');
            }
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    private function date(?string $value, int $line): ?string
    {
        if ($value === null) {
            return null;
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $date = Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1]);
            if ($date->isPast()) {
                return $date->toDateString();
            }
        }
        $this->fail("Dòng {$line}: ngày sinh ghi dạng ngày/tháng/năm, ví dụ 05/09/1985.");
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
