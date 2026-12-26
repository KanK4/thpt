<?php

namespace App\Services\Imports;

use App\Models\AcademicYear;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Dựng tệp Excel mẫu để quản trị chỉ việc sửa thông tin rồi tải lên (nhập học sinh, nhập thời khóa biểu lớp).
 * Sheet đầu tiên là dữ liệu (bộ đọc chỉ lấy sheet này); sheet "Hướng dẫn" và "DanhMuc" nằm sau.
 * Mọi ô định dạng văn bản (không mất số 0 đầu của mã), cột có ô chọn lấy từ dữ liệu thật của trường,
 * nhập sai độ dài thì Excel báo ngay. Không đụng quyền: nơi gọi phải kiểm.
 */
final class ImportTemplateBuilder
{
    /** Số dòng dữ liệu được định dạng sẵn. */
    private const ROWS = 1000;

    public function students(School $school): Spreadsheet
    {
        $year = AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first();
        $classes = $year === null ? [] : SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $year->id)
            ->orderBy('grade_level')->orderBy('name')->pluck('name')->all();
        $class = $classes[0] ?? '12A1';

        return $this->build(
            'DanhSach',
            [
                ['key' => 'ma_hoc_sinh', 'title' => 'Mã học sinh', 'width' => 16, 'length' => [1, 30], 'hint' => 'Chữ và số, không dấu, không cách, tối đa 30 ký tự. Mỗi học sinh một mã riêng.'],
                ['key' => 'ho_ten', 'title' => 'Họ tên', 'width' => 30, 'length' => [1, 150], 'hint' => 'Họ và tên đầy đủ, tối đa 150 ký tự.'],
                ['key' => 'ngay_sinh', 'title' => 'Ngày sinh', 'width' => 16, 'length' => [8, 10], 'hint' => 'Gõ theo dạng 15/03/2008 (ngày/tháng/năm).'],
                ['key' => 'gioi_tinh', 'title' => 'Giới tính', 'width' => 12, 'list' => 'Nam,Nữ', 'hint' => 'Chọn Nam hoặc Nữ, hoặc để trống.'],
                ['key' => 'so_dien_thoai', 'title' => 'Số điện thoại', 'width' => 18, 'length' => [0, 20], 'hint' => 'Không bắt buộc. Chỉ gồm số, dấu + . - và cách.'],
                ['key' => 'lop', 'title' => 'Lớp', 'width' => 12, 'range' => 'lop', 'hint' => 'Chọn lớp trong danh sách. Chỉ có các lớp của năm học hiện tại'.($year ? " ({$year->name})." : '.')],
                ['key' => 'phu_huynh', 'title' => 'Phụ huynh', 'width' => 28, 'length' => [0, 150], 'hint' => 'Họ tên phụ huynh. Không bắt buộc.'],
                ['key' => 'sdt_phu_huynh', 'title' => 'SĐT phụ huynh', 'width' => 18, 'length' => [0, 20], 'hint' => 'Không bắt buộc.'],
                ['key' => 'dia_chi', 'title' => 'Địa chỉ', 'width' => 40, 'length' => [0, 255], 'hint' => 'Không bắt buộc.'],
            ],
            [
                ['VD001', 'Nguyễn Văn A', '15/03/2008', 'Nam', '0912345678', $class, 'Nguyễn Văn C', '0987654321', 'Việt Trì, Phú Thọ'],
                ['VD002', 'Trần Thị B', '01/07/2008', 'Nữ', '', $class, '', '', ''],
            ],
            ['lop' => $classes],
            [
                'Cách dùng',
                '1. Ở sheet "DanhSach", xóa 2 dòng ví dụ (VD001, VD002, chữ xám) rồi nhập học sinh của bạn, mỗi học sinh một dòng, bắt đầu từ dòng 2.',
                '2. KHÔNG đổi, không xóa, không thêm cột và không đổi tên ở dòng tiêu đề (dòng 1).',
                '3. Cột Lớp và Giới tính chọn từ danh sách xổ xuống. Lớp phải có sẵn ở trang "Lớp và phân công".',
                '4. Xong thì lưu tệp (giữ định dạng .xlsx), vào trang Nhập học sinh và tải lên. Hệ thống kiểm tra từng dòng và cho xem trước, chưa ghi gì cho đến khi bạn xác nhận.',
                '5. Có một dòng lỗi thì cả tệp chưa được nhập; sửa theo thông báo rồi tải lại.',
                '',
                'Các cột',
                'Mã học sinh (bắt buộc): chữ và số, tối đa 30 ký tự. Tên đăng nhập sẽ là HS + mã và PH + mã.',
                'Họ tên (bắt buộc), Ngày sinh (bắt buộc, dd/mm/yyyy, không ở tương lai), Lớp (bắt buộc).',
                'Giới tính và Số điện thoại: không bắt buộc.',
            ],
        );
    }

    public function teachers(School $school): Spreadsheet
    {
        $subjects = Subject::query()->where('school_id', $school->id)->orderBy('name')->pluck('name')->all();

        return $this->build(
            'GiaoVien',
            [
                ['key' => 'Mã giáo viên', 'title' => 'Mã giáo viên', 'width' => 16, 'hint' => 'Mã giáo viên', 'length' => [0, 255]],
                ['key' => 'Họ tên', 'title' => 'Họ tên', 'width' => 30, 'hint' => 'Họ tên', 'length' => [0, 255]],
                ['key' => 'Môn học', 'title' => 'Môn học', 'width' => 22, 'hint' => 'Môn học', 'range' => 'mon'],
                ['key' => 'Ngày sinh', 'title' => 'Ngày sinh', 'width' => 16, 'hint' => 'Ngày sinh', 'length' => [0, 255]],
                ['key' => 'Giới tính', 'title' => 'Giới tính', 'width' => 12, 'hint' => 'Giới tính', 'list' => 'Nam,Nữ'],
                ['key' => 'Số điện thoại', 'title' => 'Số điện thoại', 'width' => 18, 'hint' => 'Số điện thoại', 'length' => [0, 255]],
                ['key' => 'Địa chỉ', 'title' => 'Địa chỉ', 'width' => 40, 'hint' => 'Địa chỉ', 'length' => [0, 255]],
            ],
            [['VD001', 'Nguyễn Văn A', $subjects[0] ?? 'Toán', '05/09/1985', 'Nam', '0912345678', 'Việt Trì, Phú Thọ']],
            ['mon' => $subjects],
            [
                'Cách dùng',
                '1. Ở sheet "GiaoVien", xóa dòng ví dụ rồi nhập mỗi giáo viên một dòng, bắt đầu từ dòng 2.',
                '2. Không đổi tên, không xóa cột ở dòng tiêu đề.',
                '3. Bắt buộc: Mã giáo viên, Họ tên, Môn học (chọn trong danh sách). Ngày sinh ghi ngày/tháng/năm.',
                '4. Lưu tệp .xlsx rồi tải lên ở trang Nhập giáo viên.',
            ],
        );
    }

    public function timetable(School $school): Spreadsheet
    {
        $year = AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first();
        $classes = $year === null ? [] : SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $year->id)
            ->orderBy('grade_level')->orderBy('name')->pluck('name')->all();
        $subjects = Subject::query()->where('school_id', $school->id)->orderBy('code')->pluck('code')->all();
        $teachers = Teacher::query()->where('school_id', $school->id)->orderBy('teacher_code')->pluck('teacher_code')->all();
        $rooms = Room::query()->where('school_id', $school->id)->orderBy('name')->pluck('name')->all();
        $periods = Period::query()->where('school_id', $school->id)->orderBy('number')->pluck('number')->map(fn ($n): string => (string) $n)->all();

        return $this->build(
            'TKB',
            [
                ['key' => 'lop', 'title' => 'lop', 'width' => 12, 'range' => 'lop', 'hint' => 'Chọn lớp trong danh sách.'],
                ['key' => 'thu', 'title' => 'thu', 'width' => 8, 'list' => '2,3,4,5,6,7,CN', 'hint' => '2 đến 7 là thứ Hai đến thứ Bảy, CN là Chủ nhật.'],
                ['key' => 'tiet', 'title' => 'tiet', 'width' => 8, 'range' => 'tiet', 'hint' => 'Số tiết trong ngày.'],
                ['key' => 'mon', 'title' => 'mon', 'width' => 14, 'range' => 'mon', 'hint' => 'Chọn mã môn.'],
                ['key' => 'ma_gv', 'title' => 'ma_gv', 'width' => 14, 'range' => 'ma_gv', 'hint' => 'Chọn mã giáo viên. Giáo viên phải được phân công dạy môn đó cho lớp đó.'],
                ['key' => 'phong', 'title' => 'phong', 'width' => 14, 'range' => 'phong', 'hint' => 'Không bắt buộc. Chọn phòng hoặc để trống.'],
            ],
            [
                [$classes[0] ?? '12A1', '2', '1', $subjects[0] ?? 'TOAN', $teachers[0] ?? '0123', $rooms[0] ?? ''],
                [$classes[0] ?? '12A1', '2', '2', $subjects[1] ?? ($subjects[0] ?? 'VAN'), $teachers[1] ?? ($teachers[0] ?? '0124'), $rooms[0] ?? ''],
            ],
            ['lop' => $classes, 'tiet' => $periods, 'mon' => $subjects, 'ma_gv' => $teachers, 'phong' => $rooms],
            [
                'Cách dùng',
                '1. Ở sheet "TKB", xóa 2 dòng ví dụ (chữ xám) rồi nhập từng tiết học, mỗi tiết một dòng, bắt đầu từ dòng 2.',
                '2. KHÔNG đổi tên các cột ở dòng 1 (lop, thu, tiet, mon, ma_gv, phong).',
                '3. Các cột đều chọn từ danh sách xổ xuống (lấy từ dữ liệu của trường), nên không gõ tay để tránh sai chính tả.',
                '4. Lớp nào có trong tệp sẽ bị THAY TOÀN BỘ thời khóa biểu của học kỳ đã chọn; lớp không có trong tệp được giữ nguyên.',
                '5. Muốn sửa thời khóa biểu hiện có: ở trang Thời khóa biểu lớp bấm "Xuất CSV", mở bằng Excel, sửa rồi nhập lại.',
                '6. Hệ thống kiểm tra trùng giáo viên, trùng phòng và phân công, cho xem trước, chưa ghi gì cho đến khi bạn xác nhận.',
            ],
        );
    }

    public function write(Spreadsheet $book, string $path = 'php://output'): void
    {
        (new Xlsx($book))->save($path);
    }

    /**
     * @param list<array<string, mixed>> $columns
     * @param list<list<string>> $examples
     * @param array<string, list<string>> $lists
     * @param list<string> $guide
     */
    private function build(string $title, array $columns, array $examples, array $lists, array $guide): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle($title);
        $last = Coordinate::stringFromColumnIndex(count($columns));

        // Sheet danh mục (đặt sau cùng): nguồn của các ô chọn.
        $catalog = $book->createSheet()->setTitle('DanhMuc');
        $ranges = [];
        $col = 1;
        foreach ($lists as $name => $values) {
            $letter = Coordinate::stringFromColumnIndex($col++);
            $catalog->setCellValueExplicit($letter.'1', $name, DataType::TYPE_STRING);
            foreach (array_values($values) as $i => $value) {
                $catalog->setCellValueExplicit($letter.($i + 2), (string) $value, DataType::TYPE_STRING);
            }
            if ($values !== []) {
                $ranges[$name] = "DanhMuc!\${$letter}\$2:\${$letter}\$".(count($values) + 1);
            }
        }

        foreach ($columns as $i => $column) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit($letter.'1', (string) $column['title'], DataType::TYPE_STRING);
            $sheet->getColumnDimension($letter)->setWidth((float) $column['width']);

            $body = $letter.'2:'.$letter.(self::ROWS + 1);
            $sheet->getStyle($body)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $sheet->setDataValidation($body, $this->validation($column, $ranges));
        }

        foreach ($examples as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1).($r + 2), $value, DataType::TYPE_STRING);
            }
        }

        $header = $sheet->getStyle("A1:{$last}1");
        $header->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $header->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2C4FD9');
        $header->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getStyle('A2:'.$last.(count($examples) + 1))->getFont()->setItalic(true)->getColor()->setARGB('FF8A8F9C');
        $sheet->freezePane('A2');

        $help = $book->createSheet()->setTitle('Hướng dẫn');
        foreach ($guide as $i => $line) {
            $help->setCellValueExplicit('A'.($i + 1), $line, DataType::TYPE_STRING);
            if (in_array($line, ['Cách dùng', 'Các cột'], true)) {
                $help->getStyle('A'.($i + 1))->getFont()->setBold(true)->setSize(13);
            }
        }
        $help->getColumnDimension('A')->setWidth(120);
        $help->getStyle('A1:A'.count($guide))->getAlignment()->setWrapText(true);

        // Thứ tự sheet: dữ liệu, hướng dẫn, danh mục.
        $book->setActiveSheetIndex(0);
        $book->removeSheetByIndex($book->getIndex($catalog));
        $book->addSheet($catalog);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /**
     * @param array<string, mixed> $column
     * @param array<string, string> $ranges
     */
    private function validation(array $column, array $ranges): DataValidation
    {
        $v = new DataValidation();
        $v->setAllowBlank(true)->setShowInputMessage(true)->setShowErrorMessage(true);
        $v->setPromptTitle(mb_substr((string) $column['title'], 0, 32))->setPrompt((string) $column['hint']);
        $v->setErrorStyle(DataValidation::STYLE_STOP)->setErrorTitle('Giá trị không hợp lệ');

        if (isset($column['list']) || isset($column['range'])) {
            $v->setType(DataValidation::TYPE_LIST)->setShowDropDown(true);
            $v->setFormula1(isset($column['list']) ? '"'.$column['list'].'"' : ($ranges[$column['range']] ?? '""'));
            $v->setError('Hãy chọn một giá trị trong danh sách.');

            return $v;
        }

        [$min, $max] = $column['length'];
        $v->setType(DataValidation::TYPE_TEXTLENGTH)->setOperator(DataValidation::OPERATOR_BETWEEN);
        $v->setFormula1((string) $min)->setFormula2((string) $max);
        $v->setError("Độ dài phải từ {$min} đến {$max} ký tự.");

        return $v;
    }
}
