<?php

namespace App\Services\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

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

    public function attempt(string $username, string $password, string $ip = '', string $deviceToken = ''): LoginResult
    {
        $user = User::where('username', $username)->first();

        if ($user === null) {
            Hash::check($password, self::DUMMY_HASH);

            return LoginResult::failed(self::GENERIC_ERROR);
        }

        // Quản trị: không khóa cả tài khoản (tránh bị người khác cố ý làm khóa)
        if ($user->role === Role::Admin) {
            return $this->attemptAdmin($user, $password, $ip, $deviceToken);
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

    /** Dấu nhận biết thiết bị đã từng đăng nhập quản trị; đổi mật khẩu thì hết hiệu lực. */
    public function deviceToken(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->password, (string) config('app.key'));
    }

    /**
     * Đếm lần sai theo địa chỉ IP. Thiết bị quen đếm riêng, nên vẫn vào được
     * khi có người khác trong cùng mạng Wi-Fi làm IP đó bị chặn.
     */
    private function attemptAdmin(User $user, string $password, string $ip, string $deviceToken): LoginResult
    {
        $trusted = hash_equals($this->deviceToken($user), $deviceToken);
        $key = 'admin-login:'.$user->id.':'.($trusted ? 'device:'.$deviceToken : 'ip:'.$ip);

        if (RateLimiter::tooManyAttempts($key, config('security.max_login_attempts'))) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return LoginResult::failed("Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau {$minutes} phút.");
        }

        if (! $user->is_active || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, config('security.admin_block_minutes') * 60);

            return LoginResult::failed(self::GENERIC_ERROR);
        }

        RateLimiter::clear($key);
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()])->save();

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
