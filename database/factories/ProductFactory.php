<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->words(2, true)),
            'category' => fake()->randomElement(Product::CATEGORIES),
            'price' => fake()->numberBetween(20, 3000),
            'image' => '/products/placeholder.svg',
            'description' => fake()->sentence(4),
        ];
    }
}
