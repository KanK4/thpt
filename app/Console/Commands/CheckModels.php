<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class CheckModels extends Command
{
    protected $signature = 'dev:check-models';

    protected $description = 'Kiểm tra mọi Model trong app/Models đọc được bảng CSDL tương ứng (chỉ đọc, không ghi)';

    public function handle(): int
    {
        $failed = 0;

        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\' . basename($file, '.php');

            try {
                /** @var Model $model */
                $model = new $class();
                $count = $model->newQuery()->count();
                $this->line(sprintf('OK   %-22s %-26s %d dòng', class_basename($class), $model->getTable(), $count));
            } catch (\Throwable $e) {
                $failed++;
                $this->error('LỖI ' . class_basename($class) . ': ' . $e->getMessage());
            }
        }

        $this->newLine();

        if ($failed > 0) {
            $this->error("$failed Model bị lỗi.");

            return self::FAILURE;
        }

        $this->info('Tất cả Model đọc được CSDL.');

        return self::SUCCESS;
    }
}
