<?php

namespace App\Services\Auth;

use App\Models\User;

/**
 * Nghiệp vụ đổi mật khẩu. Mật khẩu được băm tự động nhờ cast 'hashed' của Model User.
 */
class PasswordChangeService
{
    public function change(User $user, string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
        ])->save();
    }
}
