<?php
namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => (string) fake()->unique()->numerify('9########'),
            'email' => null,
            'password' => 'password',
            'role' => Role::Customer,
            'status' => 'active',
            'city' => 'Lubumbashi',
        ];
    }
}
