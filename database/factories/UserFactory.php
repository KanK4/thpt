<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    /** Băm một lần dùng chung để nạp hàng nghìn tài khoản mẫu không bị chậm. Chỉ dùng cho dữ liệu mẫu. */
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'username' => 'U' . fake()->unique()->numerify('######'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Student,
            'full_name' => fake()->name(),
            'must_change_password' => false,
            'is_active' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function teacher(): static
    {
        return $this->state(['role' => Role::Teacher]);
    }

    public function student(): static
    {
        return $this->state(['role' => Role::Student]);
    }

    public function guardian(): static
    {
        return $this->state(['role' => Role::Guardian]);
    }
        public function passwordChanged(): static
    {
        return $this->state(['must_change_password' => false]);
    }
}
