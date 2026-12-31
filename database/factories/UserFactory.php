<?php

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => UserRole::Teacher,
            'is_active' => true,
        ];
    }

    public function responsable(): static
    {
        return $this->state(['role' => UserRole::Responsable]);
    }
}
