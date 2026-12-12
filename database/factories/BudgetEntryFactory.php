<?php

namespace Database\Factories;

use App\Models\BudgetEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetEntry>
 */
class BudgetEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'department' => fake()->randomElement(BudgetEntry::DEPARTMENTS),
            'type' => fake()->randomElement(BudgetEntry::TYPES),
            'description' => ucfirst(fake()->words(2, true)),
            'amount' => fake()->numberBetween(100, 20000),
        ];
    }
}
