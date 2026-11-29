<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Xóa tệp CSV tạm của lần nhập danh sách học sinh bỏ dở (không xác nhận, không tải lại).
 * Tệp nằm ở đĩa local (private), tên {user_id}-{uuid}.csv; quá import.students.temp_ttl_hours thì xóa.
 */
class CleanImportTempFiles extends Command
{
    protected $signature = 'import:clean-temp';

    protected $description = 'Xóa tệp tạm nhập danh sách học sinh đã quá hạn giữ';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $limit = now()->subHours((int) config('import.students.temp_ttl_hours'))->getTimestamp();
        $deleted = 0;

        foreach ($disk->files('imports/students') as $file) {
            if ($disk->lastModified($file) < $limit) {
                $disk->delete($file);
                $deleted++;
            }
        }

        $this->info("Da xoa {$deleted} tep tam.");

        return self::SUCCESS;
    }
}