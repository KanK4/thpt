<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\Deployment\DeploymentChecker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Throwable;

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

        foreach ([...DeploymentChecker::fromConfig()->check(), ...$this->checkAdmins()] as $result) {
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

    /** @return list<array{status: string, message: string}> */
    private function checkAdmins(): array
    {
        try {
            $admins = User::query()->where('role', Role::Admin->value)->get();
        } catch (Throwable) {
            return [['status' => DeploymentChecker::WARN, 'message' => 'Khong doc duoc CSDL nen chua kiem duoc tai khoan quan tri.']];
        }

        $results = [];

        // Mật khẩu mẫu nằm công khai trong seeder
        if ($admins->contains(fn (User $user): bool => Hash::check('Admin@12345', $user->password))) {
            $results[] = ['status' => DeploymentChecker::FAIL, 'message' => 'Tai khoan quan tri con dung mat khau mau (chay php artisan admin:reset-password).'];
        }

        if ($admins->contains(fn (User $user): bool => strtolower($user->username) === 'admin')) {
            $results[] = ['status' => DeploymentChecker::WARN, 'message' => 'Con tai khoan quan tri ten "admin", de bi do (chay php artisan admin:rename).'];
        }

        return $results;
    }
}