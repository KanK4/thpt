<?php

namespace App\Console\Commands;

use App\Services\Deployment\DeploymentChecker;
use Illuminate\Console\Command;

/**
 * In kết quả kiểm cấu hình chạy thật. Có lỗi thì thoát mã 1 (dùng được trong script triển khai).
 */
class CheckDeployment extends Command
{
    protected $signature = 'deploy:check';

    protected $description = 'Kiem tra cau hinh san sang chay that (khong in gia tri bi mat)';

    public function handle(): int
    {
        $tags = [
            DeploymentChecker::OK => 'OK',
            DeploymentChecker::WARN => 'CANH BAO',
            DeploymentChecker::FAIL => 'LOI',
        ];

        $failed = 0;

        foreach (DeploymentChecker::fromConfig()->check() as $result) {
            $this->line("[{$tags[$result['status']]}] {$result['message']}");

            if ($result['status'] === DeploymentChecker::FAIL) {
                $failed++;
            }
        }

        if ($failed > 0) {
            $this->error("Chua san sang chay that: con {$failed} loi.");

            return self::FAILURE;
        }

        $this->info('San sang chay that.');

        return self::SUCCESS;
    }
}