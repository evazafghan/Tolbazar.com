<?php

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * TEST/DEV ONLY factory for users.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'phone' => '+937'.fake()->unique()->numerify('########'),
            'phone_verified_at' => now(),
            'name' => fake()->name(),
            'locale' => 'ps-AF',
            'status' => 'active',
        ];
    }

    public function withRole(string $role): static
    {
        return $this->afterCreating(fn (User $u) => $u->assignRole($role));
    }

    public function suspended(): static
    {
        return $this->state(['status' => 'suspended']);
    }
}
