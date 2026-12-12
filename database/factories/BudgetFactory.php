<?php

namespace Database\Factories;

use App\Models\Budget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    public function definition(): array
    {
        $planned = fake()->numberBetween(1000, 20000);

        return [
            'category' => fake()->randomElement(Budget::CATEGORIES),
            'year' => 2026,
            'month' => fake()->numberBetween(1, 12),
            'planned' => $planned,
            'spent' => fake()->numberBetween(0, $planned),
            'notes' => null,
        ];
    }
}
