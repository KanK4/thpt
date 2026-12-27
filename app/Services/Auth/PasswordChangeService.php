<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Nghiệp vụ đổi mật khẩu. Mật khẩu được băm tự động nhờ cast 'hashed' của Model User.
 */
class PasswordChangeService
{
    public function change(User $user, string $newPassword, string $currentSessionId): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
        ])->save();

        // Đăng xuất mọi thiết bị khác, giữ lại phiên đang đổi mật khẩu
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $currentSessionId)->delete();
    }
}
