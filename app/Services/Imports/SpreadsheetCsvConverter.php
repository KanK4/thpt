<?php

namespace App\Services\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/**
 * Đưa tệp tải lên về nội dung CSV UTF-8 để dùng chung bộ đọc CSV sẵn có. Tệp .xlsx: lấy SHEET ĐẦU TIÊN,
 * ngày dạng ngày của Excel đổi về dd/mm/yyyy, công thức lấy giá trị tính được, bỏ các dòng trống cuối.
 * Tệp CSV/TXT trả nguyên nội dung. Lỗi ném ValidationException khóa "file". Không đụng CSDL, không kiểm quyền.
 */
final class SpreadsheetCsvConverter
{
    public function contentOf(UploadedFile $file, int $maxRows): string
    {
        $isXlsx = strtolower((string) $file->getClientOriginalExtension()) === 'xlsx';

        if (! $isXlsx) {
            return (string) file_get_contents($file->getRealPath());
        }

        return $this->fromXlsx($file->getRealPath(), $maxRows);
    }

    private function fromXlsx(string $path, int $maxRows): string
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadEmptyCells(false);
            $book = $reader->load($path);
            $sheet = $book->getSheet(0);
            $highestRow = $sheet->getHighestDataRow();
            $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Không đọc được tệp Excel. Hãy dùng tệp .xlsx tải từ nút "Tải mẫu Excel" hoặc lưu lại dạng "Excel Workbook (.xlsx)".']);
        }

        if ($highestRow > $maxRows + 1 + 2000) {
            throw ValidationException::withMessages(['file' => "Tệp có quá nhiều dòng (tối đa {$maxRows} dòng dữ liệu)."]);
        }

        $stream = fopen('php://temp', 'r+');
        $kept = [];

        for ($r = 1; $r <= $highestRow; $r++) {
            $row = [];

            for ($c = 1; $c <= $highestCol; $c++) {
                $cell = $sheet->getCell([$c, $r]);
                $value = $cell->getValue();

                if ($value === null || $value === '') {
                    $row[] = '';
                } elseif (is_numeric($value) && Date::isDateTime($cell)) {
                    $row[] = Date::excelToDateTimeObject($value)->format('d/m/Y');
                } else {
                    $row[] = trim((string) $cell->getFormattedValue());
                }
            }

            if (array_filter($row, fn (string $v): bool => $v !== '') !== []) {
                $kept[] = $row;
            }
        }

        $book->disconnectWorksheets();

        foreach ($kept as $row) {
            fputcsv($stream, $row, ',', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
