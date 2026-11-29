<?php

namespace Tests\Feature\Imports;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Lệnh dọn tệp tạm nhập danh sách: chỉ xóa tệp quá hạn. Không cần CSDL.
 */
class CleanImportTempFilesTest extends TestCase
{
    private const DIR = 'imports/students';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function makeTempFile(string $name, int $hoursOld): void
    {
        $path = self::DIR.'/'.$name;
        Storage::disk('local')->put($path, 'a,b,c');
        touch(Storage::disk('local')->path($path), time() - $hoursOld * 3600);
    }

    public function test_xoa_tep_qua_han_va_giu_tep_con_moi(): void
    {
        $this->makeTempFile('1-cu.csv', 30);
        $this->makeTempFile('1-moi.csv', 1);

        $this->artisan('import:clean-temp')
            ->expectsOutput('Da xoa 1 tep tam.')
            ->assertExitCode(0);

        Storage::disk('local')->assertMissing(self::DIR.'/1-cu.csv');
        Storage::disk('local')->assertExists(self::DIR.'/1-moi.csv');
    }

    public function test_thu_muc_trong_thi_khong_loi(): void
    {
        $this->artisan('import:clean-temp')
            ->expectsOutput('Da xoa 0 tep tam.')
            ->assertExitCode(0);
    }

    public function test_doi_thoi_han_bang_cau_hinh(): void
    {
        config(['import.students.temp_ttl_hours' => 48]);
        $this->makeTempFile('1-cu.csv', 30);

        $this->artisan('import:clean-temp')->assertExitCode(0);

        Storage::disk('local')->assertExists(self::DIR.'/1-cu.csv');
    }
}