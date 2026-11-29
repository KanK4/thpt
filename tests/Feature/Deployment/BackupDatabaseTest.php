<?php

namespace Tests\Feature\Deployment;

use App\Services\Backup\DatabaseBackupService;
use Closure;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Sao lưu CSDL: dựng lệnh, ghi tệp, báo lỗi, dọn bản cũ, lệnh db:backup. Không gọi mysqldump thật, không cần CSDL.
 */
class BackupDatabaseTest extends TestCase
{
    private const DIR = 'backups-test';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /** @return array<string, mixed> */
    private function config(): array
    {
        return ['mysqldump_path' => 'mysqldump', 'directory' => self::DIR, 'keep_days' => 14, 'timeout' => 300];
    }

    /**
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function database(array $override = []): array
    {
        return array_replace([
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'hoc_tap_thpt',
            'username' => 'root',
            'password' => 'bi-mat-123',
        ], $override);
    }

    /** Hàm chạy giả: ghi nội dung vào tệp --result-file rồi trả mã thoát. */
    private function runner(int $code = 0, string $error = '', ?string $content = "-- dump\n"): Closure
    {
        return function (array $command, array $env) use ($code, $error, $content): array {
            foreach ($command as $arg) {
                if ($content !== null && str_starts_with($arg, '--result-file=')) {
                    file_put_contents(substr($arg, strlen('--result-file=')), $content);
                }
            }

            return [$code, $error];
        };
    }

    private function service(?Closure $runner = null, array $database = []): DatabaseBackupService
    {
        return new DatabaseBackupService($this->config(), $this->database($database), $runner ?? $this->runner());
    }

    private function storedFiles(): int
    {
        return count(Storage::disk('local')->allFiles(self::DIR));
    }

    private function makeOldFile(string $name, int $daysOld): void
    {
        $path = self::DIR.'/'.$name;
        Storage::disk('local')->put($path, '-- old');
        touch(Storage::disk('local')->path($path), time() - $daysOld * 86400);
    }

    public function test_lenh_mysqldump_dung_tham_so_va_mat_khau_chi_nam_o_bien_moi_truong(): void
    {
        [$command, $env] = $this->service()->command('/tmp/x.sql');

        $this->assertSame('mysqldump', $command[0]);
        $this->assertContains('--host=127.0.0.1', $command);
        $this->assertContains('--port=3306', $command);
        $this->assertContains('--user=root', $command);
        $this->assertContains('--single-transaction', $command);
        $this->assertContains('--result-file=/tmp/x.sql', $command);
        $this->assertSame('hoc_tap_thpt', $command[array_key_last($command)]);
        $this->assertSame(['MYSQL_PWD' => 'bi-mat-123'], $env);
        $this->assertStringNotContainsString('bi-mat-123', implode(' ', $command));
    }

    public function test_khong_co_mat_khau_thi_khong_dat_bien_moi_truong(): void
    {
        [, $env] = $this->service(null, ['password' => ''])->command('/tmp/x.sql');

        $this->assertSame([], $env);
    }

    public function test_sao_luu_thanh_cong_ghi_tep_dung_ten(): void
    {
        $path = $this->service()->run();

        $this->assertFileExists($path);
        $this->assertMatchesRegularExpression('/db-hoc_tap_thpt-\d{8}-\d{6}\.sql$/', $path);
        $this->assertStringContainsString('-- dump', (string) file_get_contents($path));
    }

    public function test_mysqldump_loi_thi_bao_loi_xoa_tep_do_va_khong_lo_mat_khau(): void
    {
        try {
            $this->service($this->runner(2, 'Access denied for user root'))->run();
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('ma 2', $e->getMessage());
            $this->assertStringContainsString('Access denied', $e->getMessage());
            $this->assertStringNotContainsString('bi-mat-123', $e->getMessage());
            $this->assertSame(0, $this->storedFiles());

            return;
        }

        $this->fail('mysqldump loi phai bao loi');
    }

    public function test_tep_sao_luu_rong_hoac_khong_co_thi_bao_loi(): void
    {
        $this->expectException(RuntimeException::class);

        $this->service($this->runner(0, '', null))->run();
    }

    public function test_csdl_khong_phai_mysql_thi_bi_tu_choi(): void
    {
        $this->expectException(RuntimeException::class);

        $this->service(null, ['driver' => 'sqlite'])->run();
    }

    public function test_thieu_ten_csdl_thi_bi_tu_choi(): void
    {
        $this->expectException(RuntimeException::class);

        $this->service(null, ['database' => ''])->run();
    }

    public function test_don_ban_cu_chi_xoa_tep_sao_luu_qua_han(): void
    {
        $this->makeOldFile('db-hoc_tap_thpt-20260101-020000.sql', 20);
        $this->makeOldFile('db-hoc_tap_thpt-20261128-020000.sql', 1);
        $this->makeOldFile('ghi-chu.txt', 30);

        $this->assertSame(1, $this->service()->prune());

        Storage::disk('local')->assertMissing(self::DIR.'/db-hoc_tap_thpt-20260101-020000.sql');
        Storage::disk('local')->assertExists(self::DIR.'/db-hoc_tap_thpt-20261128-020000.sql');
        Storage::disk('local')->assertExists(self::DIR.'/ghi-chu.txt');
    }

    public function test_lenh_db_backup_thanh_cong_thoat_ma_0_va_khong_in_mat_khau(): void
    {
        $this->app->instance(DatabaseBackupService::class, $this->service());

        $this->artisan('db:backup')
            ->expectsOutputToContain('Da sao luu')
            ->expectsOutputToContain('Da xoa 0 ban cu.')
            ->assertExitCode(0);

        $this->assertSame(1, $this->storedFiles());
    }

    public function test_lenh_db_backup_loi_thi_thoat_ma_1(): void
    {
        $this->app->instance(DatabaseBackupService::class, $this->service($this->runner(1, 'loi gia lap')));

        $this->artisan('db:backup')
            ->expectsOutputToContain('Sao luu that bai')
            ->assertExitCode(1);
    }
}