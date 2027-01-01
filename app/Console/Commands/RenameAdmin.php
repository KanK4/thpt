<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Đổi tên đăng nhập của tài khoản quản trị. Chỉ chạy được trên máy chủ.
 * Dùng: php artisan admin:rename <tên cũ> <tên mới>
 */
class RenameAdmin extends Command
{
    /** 6-50 ký tự, không bắt đầu bằng HS, PH, GV (trang đăng nhập tự nhận vai trò theo tiền tố). */
    public const PATTERN = '/^(?!hs|ph|gv)[a-z0-9._-]{6,50}$/i';

    protected $signature = 'admin:rename {old : Tên đăng nhập hiện tại} {new : Tên đăng nhập mới}';

    protected $description = 'Đổi tên đăng nhập của quản trị';

    public function handle(): int
    {
        $user = User::query()->where('role', Role::Admin->value)->where('username', $this->argument('old'))->first();
        $new = (string) $this->argument('new');

        if ($user === null) {
            $this->error('Không có tài khoản quản trị tên này.');

            return self::FAILURE;
        }

        // Không bắt đầu bằng HS, PH, GV vì trang đăng nhập sẽ tự chuyển sang vai trò đó
        if (! preg_match(self::PATTERN, $new)) {
            $this->error('Tên mới cần 6-50 ký tự (chữ không dấu, số, . _ -) và không bắt đầu bằng HS, PH, GV.');

            return self::FAILURE;
        }

        if (User::query()->where('username', $new)->exists()) {
            $this->error('Tên này đã có người dùng.');

            return self::FAILURE;
        }

        $user->forceFill(['username' => $new])->save();
        $this->info("Đã đổi tên đăng nhập thành {$new}.");

        return self::SUCCESS;
    }
}
