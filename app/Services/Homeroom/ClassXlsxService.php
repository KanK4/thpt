<?php

namespace App\Services\Homeroom;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ghi các dòng của ClassExportService::rows($matrix, $subjectId, false) ra tệp .xlsx. Không đụng CSDL, không kiểm quyền.
 * Mọi ô ghi dạng CHUỖI tường minh nên "=...", "@..." không bao giờ thành công thức (chống injection).
 * Điểm dưới ngưỡng đạt tô chữ đỏ (kèm đã có chữ "Dưới 5,0" ở bảng trên web, ở đây chỉ là gợi ý thị giác).
 * Cần thư viện phpoffice/phpspreadsheet và extension zip, gd: kiểm bằng available().
 */
final class ClassXlsxService
{
    public static function available(): bool
    {
        return class_exists(Spreadsheet::class) && extension_loaded('zip') && extension_loaded('gd');
    }

    /**
     * @param list<list<string>> $rows dòng đầu là tiêu đề; cột 1 và 2 là mã và tên, hai cột cuối là ĐTB chung và xếp loại
     * @param string $path mặc định ghi thẳng ra đầu ra (dùng trong streamDownload)
     */
    public function write(array $rows, string $title, string $path = 'php://output'): void
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($this->sheetTitle($title));

        $width = $rows === [] ? 0 : count($rows[0]);

        foreach ($rows as $r => $line) {
            foreach (array_values($line) as $c => $value) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1).($r + 1), (string) $value, DataType::TYPE_STRING);

                if ($r > 0 && $c >= 2 && $c <= $width - 3 && $this->isLow((string) $value)) {
                    $sheet->getStyle(Coordinate::stringFromColumnIndex($c + 1).($r + 1))->getFont()->getColor()->setARGB('FFB42318');
                }
            }
        }

        if ($width > 0) {
            $last = Coordinate::stringFromColumnIndex($width);
            $header = $sheet->getStyle("A1:{$last}1");
            $header->getFont()->setBold(true);
            $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8EDFB');

            if (count($rows) > 1) {
                $sheet->getStyle('C2:'.$last.count($rows))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            for ($c = 1; $c <= $width; $c++) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
            }

            $sheet->freezePane('C2');
        }

        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();
    }

    /** Điểm dạng "4,5" hoặc "4,5*" nhỏ hơn 5,0 (cùng ngưỡng với config grading.analysis.pass_score). */
    private function isLow(string $value): bool
    {
        $text = str_replace(',', '.', rtrim($value, '*'));

        if (! preg_match('/^\d+(\.\d+)?$/', $text)) {
            return false;
        }

        return (float) $text < (float) config('grading.analysis.pass_score', '5.0');
    }

    /** Tên trang tính: tối đa 31 ký tự, không chứa \ / ? * [ ] : */
    private function sheetTitle(string $title): string
    {
        $clean = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]+/u', '-', $title));

        return mb_substr($clean === '' ? 'Bảng điểm' : $clean, 0, 31);
    }
}
