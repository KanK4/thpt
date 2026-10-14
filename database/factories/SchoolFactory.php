<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<School> */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Trường THPT ' . fake()->lastName(),
            'code' => fake()->unique()->bothify('THPT###'),
            'is_active' => true,
        ];
    }
}
