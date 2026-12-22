<?php

namespace App\Services\Imports;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Đọc tệp CSV danh sách học sinh thành các StudentImportRow đã chuẩn hóa. Lớp thuần: không đụng CSDL, không kiểm quyền.
 * Nhận dấu phân cách phẩy, chấm phẩy hoặc tab; bỏ BOM UTF-8; tên cột không phân biệt dấu và hoa thường.
 * Lỗi cả tệp (không đọc được, không phải UTF-8, thiếu cột, quá nhiều dòng) ném ValidationException khóa "file".
 * Lỗi từng dòng được ghi vào StudentImportRow::$errors, không ném.
 */
final class StudentImportParser
{
    /** Tên chuẩn => các tên cột chấp nhận (đã bỏ dấu, chữ thường, gạch dưới). Tên đầu tiên dùng trong thông báo lỗi. */
    private const COLUMNS = [
        'student_code' => ['ma_hoc_sinh', 'ma_hs', 'student_code', 'ma'],
        'full_name' => ['ho_ten', 'ho_va_ten', 'full_name', 'ten'],
        'date_of_birth' => ['ngay_sinh', 'date_of_birth', 'dob'],
        'gender' => ['gioi_tinh', 'gender'],
        'phone' => ['so_dien_thoai', 'dien_thoai', 'sdt', 'phone'],
        'parent_name' => ['phu_huynh', 'ho_ten_phu_huynh', 'ten_phu_huynh'],
        // Cột "SĐT" thứ hai (sau số điện thoại học sinh) được hiểu là của phụ huynh.
        'parent_phone' => ['sdt_phu_huynh', 'so_dien_thoai_phu_huynh', 'dien_thoai_phu_huynh', 'sdt_ph', 'sdt'],
        'address' => ['dia_chi', 'address'],
        'class' => ['lop', 'ten_lop', 'class', 'class_name'],
    ];

    private const REQUIRED = ['student_code', 'full_name', 'date_of_birth', 'class'];

    /** @return list<StudentImportRow> theo thứ tự trong tệp, bỏ dòng trống */
    public function parse(string $path): array
    {
        $content = @file_get_contents($path);

        if ($content === false) {
            throw $this->fileError('Không đọc được tệp.');
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            throw $this->fileError('Tệp phải được lưu bằng mã hóa UTF-8 (CSV UTF-8).');
        }

        if (trim($content) === '') {
            throw $this->fileError('Tệp trống.');
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        try {
            return $this->readRows($stream, $this->delimiter($content));
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param resource $stream
     * @return list<StudentImportRow>
     */
    private function readRows($stream, string $delimiter): array
    {
        $header = fgetcsv($stream, null, $delimiter, '"', '');
        $map = $this->columnMap($header === false ? [] : $header);
        $max = (int) config('import.students.max_rows');

        $rows = [];
        $line = 1;

        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $line++;

            if (array_filter($cells, fn ($cell): bool => trim((string) $cell) !== '') === []) {
                continue;
            }

            if (count($rows) >= $max) {
                throw $this->fileError("Tệp có quá {$max} dòng dữ liệu, hãy chia nhỏ rồi nhập từng phần.");
            }

            $rows[] = $this->row($line, $cells, $map);
        }

        return $rows;
    }

    private function delimiter(string $content): string
    {
        $first = explode("\n", $content, 2)[0];
        $best = ',';
        $bestCount = substr_count($first, ',');

        foreach ([';', "\t"] as $candidate) {
            $count = substr_count($first, $candidate);

            if ($count > $bestCount) {
                $best = $candidate;
                $bestCount = $count;
            }
        }

        return $best;
    }

    /**
     * @param list<string|null> $header
     * @return array<string, int> tên chuẩn => vị trí cột
     */
    private function columnMap(array $header): array
    {
        $map = [];

        foreach ($header as $index => $cell) {
            $key = Str::of(Str::ascii((string) $cell))
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->toString();

            foreach (self::COLUMNS as $canonical => $aliases) {
                if (! isset($map[$canonical]) && in_array($key, $aliases, true)) {
                    $map[$canonical] = $index;
                    break;
                }
            }
        }

        $missing = array_values(array_filter(
            self::REQUIRED,
            fn (string $name): bool => ! isset($map[$name]),
        ));

        if ($missing !== []) {
            $names = array_map(fn (string $name): string => self::COLUMNS[$name][0], $missing);

            throw $this->fileError('Thiếu cột bắt buộc: '.implode(', ', $names).'.');
        }

        return $map;
    }

    /**
     * @param list<string|null> $cells
     * @param array<string, int> $map
     */
    private function row(int $line, array $cells, array $map): StudentImportRow
    {
        $errors = [];

        $code = $this->cell($cells, $map, 'student_code');
        if ($code === '') {
            $errors[] = 'Thiếu mã học sinh.';
        } elseif (! preg_match('/^[A-Za-z0-9]{1,30}$/', $code)) {
            $errors[] = 'Mã học sinh chỉ gồm chữ và số, tối đa 30 ký tự.';
        }

        $name = (string) preg_replace('/\s+/u', ' ', $this->cell($cells, $map, 'full_name'));
        if ($name === '') {
            $errors[] = 'Thiếu họ tên.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Họ tên tối đa 150 ký tự.';
        }

        $dobText = $this->cell($cells, $map, 'date_of_birth');
        $dob = $this->date($dobText);
        if ($dobText === '') {
            $errors[] = 'Thiếu ngày sinh.';
        } elseif ($dob === null) {
            $errors[] = 'Ngày sinh không hợp lệ (dùng dd/mm/yyyy hoặc yyyy-mm-dd).';
        } elseif ($dob > now()->toDateString()) {
            $errors[] = 'Ngày sinh không được ở tương lai.';
            $dob = null;
        }

        $genderText = $this->cell($cells, $map, 'gender');
        $gender = $this->gender($genderText);
        if ($genderText !== '' && $gender === null) {
            $errors[] = 'Giới tính phải là Nam hoặc Nữ.';
        }

        $phone = $this->cell($cells, $map, 'phone');
        if ($phone !== '' && ! preg_match('/^[0-9+ .\-]{8,20}$/', $phone)) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }

        $class = $this->cell($cells, $map, 'class');
        if ($class === '') {
            $errors[] = 'Thiếu lớp.';
        } elseif (mb_strlen($class) > 20) {
            $errors[] = 'Tên lớp tối đa 20 ký tự.';
        }

        $parentName = (string) preg_replace('/\s+/u', ' ', $this->cell($cells, $map, 'parent_name'));
        if (mb_strlen($parentName) > 150) {
            $errors[] = 'Họ tên phụ huynh tối đa 150 ký tự.';
        }

        $parentPhone = $this->cell($cells, $map, 'parent_phone');
        if ($parentPhone !== '' && ! preg_match('/^[0-9+ .\-]{8,20}$/', $parentPhone)) {
            $errors[] = 'Số điện thoại phụ huynh không hợp lệ.';
        }

        $address = $this->cell($cells, $map, 'address');
        if (mb_strlen($address) > 255) {
            $errors[] = 'Địa chỉ tối đa 255 ký tự.';
        }

        return new StudentImportRow(
            $line,
            $code,
            $name,
            $dob,
            $gender,
            $phone === '' ? null : $phone,
            $class,
            $errors,
            $parentName ?: null,
            $parentPhone ?: null,
            $address ?: null,
        );
    }

    /**
     * @param list<string|null> $cells
     * @param array<string, int> $map
     */
    private function cell(array $cells, array $map, string $key): string
    {
        $index = $map[$key] ?? null;

        return $index === null ? '' : trim((string) ($cells[$index] ?? ''));
    }

    /** Nhận dd/mm/yyyy (kể cả d/m/yyyy) và yyyy-mm-dd; trả Y-m-d hoặc null nếu sai. */
    private function date(string $text): ?string
    {
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $m)) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $text, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    private function gender(string $text): ?string
    {
        return match (Str::lower(Str::ascii($text))) {
            'nam', 'male', 'm' => 'Nam',
            'nu', 'female', 'f' => 'Nữ',
            default => null,
        };
    }

    private function fileError(string $message): ValidationException
    {
        return ValidationException::withMessages(['file' => $message]);
    }
}