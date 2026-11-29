<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackupService;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Sao lưu CSDL rồi dọn bản cũ. Lỗi thì thoát mã 1 (dùng được trong script triển khai). Không in mật khẩu.
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Sao luu CSDL bang mysqldump va xoa ban sao luu cu';

    public function handle(DatabaseBackupService $service): int
    {
        try {
            $path = $service->run();
        } catch (RuntimeException $e) {
            $this->error('Sao luu that bai: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Da sao luu: {$path}");
        $this->info('Da xoa '.$service->prune().' ban cu.');

        return self::SUCCESS;
    }
}