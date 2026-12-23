<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Đặt lại mật khẩu tài khoản quản trị khi quên. Chỉ chạy được trên máy chủ.
 * Dùng: php artisan admin:reset-password [tên đăng nhập]
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password {username? : Tên đăng nhập của quản trị}';

    protected $description = 'Đặt lại mật khẩu và mở khóa tài khoản quản trị';

    public function handle(): int
    {
        $admins = User::query()->where('role', Role::Admin->value)->orderBy('username')->pluck('username')->all();

        if ($admins === []) {
            $this->error('Chưa có tài khoản quản trị nào.');

            return self::FAILURE;
        }

        $username = $this->argument('username')
            ?? (count($admins) === 1 ? $admins[0] : $this->choice('Chọn tài khoản quản trị', $admins));

        $user = User::query()->where('role', Role::Admin->value)->where('username', $username)->first();

        if ($user === null) {
            $this->error("Không có tài khoản quản trị tên {$username}.");

            return self::FAILURE;
        }

        $min = (int) config('security.min_password_length');
        $password = (string) $this->secret("Mật khẩu mới cho {$username} (bỏ trống để tạo ngẫu nhiên)");
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(max(12, $min), symbols: false);
        } elseif (mb_strlen($password) < $min) {
            $this->error("Mật khẩu phải có ít nhất {$min} ký tự.");

            return self::FAILURE;
        } elseif ($password !== (string) $this->secret('Nhập lại mật khẩu')) {
            $this->error('Hai lần nhập không khớp.');

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => $password,
            'must_change_password' => false,
            'is_active' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        // Đăng xuất các phiên đang mở của tài khoản này
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->info("Đã đặt lại mật khẩu cho {$username}.");

        if ($generated) {
            $this->line("Mật khẩu mới: {$password}");
        }

        return self::SUCCESS;
    }
}
