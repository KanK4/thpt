<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Nghiệp vụ đăng nhập: kiểm tra mật khẩu, đếm lần sai, khóa tạm.
 * Chính sách (số lần, số phút) đọc từ config/security.php.
 */
class LoginService
{
    public const GENERIC_ERROR = 'Tên đăng nhập hoặc mật khẩu không đúng.';

    /**
     * Hash bcrypt hợp lệ dùng khi tên đăng nhập không tồn tại, để thời gian phản hồi gần giống
     * trường hợp có tài khoản (giảm chênh lệch thời gian, không xóa hoàn toàn).
     */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function attempt(string $username, string $password): LoginResult
    {
        $user = User::where('username', $username)->first();

        if ($user === null) {
            Hash::check($password, self::DUMMY_HASH);

            return LoginResult::failed(self::GENERIC_ERROR);
        }

        // Tài khoản đang khóa: không kiểm tra mật khẩu để không lộ mật khẩu đúng hay sai
        if ($user->isLocked()) {
            $minutes = max(1, (int) ceil(now()->diffInMinutes($user->locked_until, false)));

            return LoginResult::failed("Tài khoản tạm khóa do nhập sai nhiều lần. Vui lòng thử lại sau {$minutes} phút.");
        }

        $passwordOk = Hash::check($password, $user->password);

        if (! $user->is_active || ! $passwordOk) {
            if ($user->is_active) {
                $this->recordFailure($user);
            }

            return LoginResult::failed(self::GENERIC_ERROR);
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return LoginResult::success($user);
    }

    private function recordFailure(User $user): void
    {
        $attempts = $user->failed_login_attempts + 1;

        if ($attempts >= config('security.max_login_attempts')) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => now()->addMinutes(config('security.lock_minutes')),
            ])->save();

            return;
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();
    }
}
