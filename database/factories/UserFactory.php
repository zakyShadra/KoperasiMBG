<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ID_ROLE' => Role::query()->first()?->ID_ROLE ?? 1,
            'NAMA' => fake()->name(),
            'EMAIL' => fake()->unique()->safeEmail(),
            'PASSWORD' => 'password',
            'NO_HP' => fake()->phoneNumber(),
            'STATUS_AKTIF' => true,
        ];
    }
}
