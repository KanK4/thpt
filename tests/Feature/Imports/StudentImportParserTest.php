<?php

namespace Tests\Feature\Imports;

use App\Services\Imports\StudentImportParser;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Đọc CSV danh sách học sinh: tiêu đề, dấu phân cách, chuẩn hóa, lỗi từng dòng, lỗi cả tệp.
 * Lớp thuần nên không cần CSDL (không dùng RefreshDatabase).
 */
class StudentImportParserTest extends TestCase
{
    private const HEADER = "ma_hoc_sinh,ho_ten,ngay_sinh,gioi_tinh,so_dien_thoai,lop\n";

    private StudentImportParser $parser;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new StudentImportParser();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($path, $content);
        $this->files[] = $path;

        return $path;
    }

    private function assertFileError(string $content, string $message): void
    {
        try {
            $this->parser->parse($this->csv($content));
        } catch (Throwable $e) {
            $this->assertInstanceOf(ValidationException::class, $e, $message);
            $this->assertArrayHasKey('file', $e->errors(), $message);

            return;
        }

        $this->fail($message);
    }

    public function test_tep_hop_le_duoc_chuan_hoa(): void
    {
        $rows = $this->parser->parse($this->csv(
            self::HEADER
            ."001,  Nguyễn   Văn A ,15/03/2008,nam,0912345678,12A1\n"
            ."002,Trần Thị B,2008-04-01,Nữ,,12A2\n",
        ));

        $this->assertCount(2, $rows);

        $this->assertSame(2, $rows[0]->line);
        $this->assertSame('001', $rows[0]->studentCode);
        $this->assertSame('Nguyễn Văn A', $rows[0]->fullName);
        $this->assertSame('2008-03-15', $rows[0]->dateOfBirth);
        $this->assertSame('Nam', $rows[0]->gender);
        $this->assertSame('0912345678', $rows[0]->phone);
        $this->assertSame('12A1', $rows[0]->className);
        $this->assertTrue($rows[0]->isValid());

        $this->assertSame('2008-04-01', $rows[1]->dateOfBirth);
        $this->assertSame('Nữ', $rows[1]->gender);
        $this->assertNull($rows[1]->phone);
        $this->assertTrue($rows[1]->isValid());
    }

    public function test_nhan_bom_dau_cham_phay_va_tieu_de_co_dau(): void
    {
        $rows = $this->parser->parse($this->csv(
            "\xEF\xBB\xBF"."Mã học sinh;Họ tên;Ngày sinh;Giới tính;Số điện thoại;Lớp\n"
            ."003;Lê Văn C;01/02/2008;Nam;0987654321;11A1\n",
        ));

        $this->assertCount(1, $rows);
        $this->assertSame('003', $rows[0]->studentCode);
        $this->assertSame('Lê Văn C', $rows[0]->fullName);
        $this->assertSame('11A1', $rows[0]->className);
        $this->assertTrue($rows[0]->isValid());
    }

    public function test_nhan_ten_cot_tieng_anh(): void
    {
        $rows = $this->parser->parse($this->csv(
            "student_code,full_name,date_of_birth,gender,phone,class_name\n"
            ."004,Pham Thi D,2008-05-20,female,,10A1\n",
        ));

        $this->assertSame('Nữ', $rows[0]->gender);
        $this->assertSame('10A1', $rows[0]->className);
        $this->assertTrue($rows[0]->isValid());
    }

    public function test_cot_tuy_chon_vang_thi_la_null(): void
    {
        $rows = $this->parser->parse($this->csv(
            "ma_hoc_sinh,ho_ten,ngay_sinh,lop\n005,Do Van E,2008-06-30,12A1\n",
        ));

        $this->assertNull($rows[0]->gender);
        $this->assertNull($rows[0]->phone);
        $this->assertTrue($rows[0]->isValid());
    }

    public function test_thieu_cot_bat_buoc_thi_bao_loi_ca_tep(): void
    {
        $this->assertFileError("ma_hoc_sinh,ho_ten,lop\n001,A,12A1\n", 'Thieu cot ngay_sinh phai bao loi');
    }

    public function test_tep_trong_hoac_sai_ma_hoa_thi_bao_loi_ca_tep(): void
    {
        $this->assertFileError("  \n\n", 'Tep trong phai bao loi');
        $this->assertFileError(self::HEADER."001,Nguy".chr(0xE9)."n,2008-01-01,,,12A1\n", 'Tep khong phai UTF-8 phai bao loi');
    }

    public function test_bo_dong_trong_va_giu_dung_so_dong(): void
    {
        $rows = $this->parser->parse($this->csv(
            self::HEADER."001,A,2008-01-01,,,12A1\n\n002,B,2008-01-02,,,12A1\n",
        ));

        $this->assertSame([2, 4], array_map(fn ($row): int => $row->line, $rows));
    }

    public function test_loi_tung_dong_duoc_ghi_vao_dong_khong_nem(): void
    {
        $rows = $this->parser->parse($this->csv(
            self::HEADER."x y,,31/02/2009,abc,12,\n",
        ));

        $this->assertFalse($rows[0]->isValid());
        $this->assertCount(6, $rows[0]->errors);
        $this->assertNull($rows[0]->dateOfBirth);
        $this->assertNull($rows[0]->gender);
    }

    public function test_ngay_sinh_o_tuong_lai_bi_tu_choi(): void
    {
        $rows = $this->parser->parse($this->csv(
            self::HEADER."001,A,2999-01-01,,,12A1\n",
        ));

        $this->assertFalse($rows[0]->isValid());
        $this->assertNull($rows[0]->dateOfBirth);
    }

    public function test_qua_so_dong_toi_da_thi_bao_loi_ca_tep(): void
    {
        config(['import.students.max_rows' => 2]);

        $this->assertFileError(
            self::HEADER."001,A,2008-01-01,,,12A1\n002,B,2008-01-02,,,12A1\n003,C,2008-01-03,,,12A1\n",
            'Qua so dong toi da phai bao loi',
        );
    }
}