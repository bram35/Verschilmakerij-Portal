<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'admin_only' => false,
        ];
    }

    public function adminOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'admin_only' => true,
        ]);
    }
}
