<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => str_replace('.', '_', fake()->unique()->userName()),
            'password' => 'password',
            'role' => 'staf',
            'aktif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function pemilik(): static
    {
        return $this->state(fn () => ['role' => 'pemilik']);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
