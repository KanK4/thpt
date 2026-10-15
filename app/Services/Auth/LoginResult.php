<?php

namespace App\Services\Auth;

use App\Models\User;

final class LoginResult
{
    private function __construct(
        public readonly ?User $user,
        public readonly ?string $error,
    ) {
    }

    public static function success(User $user): self
    {
        return new self($user, null);
    }

    public static function failed(string $error): self
    {
        return new self(null, $error);
    }

    public function succeeded(): bool
    {
        return $this->user !== null;
    }
}
