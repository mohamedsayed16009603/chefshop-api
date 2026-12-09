<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

// Member 2 - Store: the same 10 products the Angular store showed in Milestone 1.
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['Chef Frying Pan', 'Kitchen Tools', 450, '/products/frying-pan.svg', 'Non-stick 28 cm pan'],
            ['Wooden Spoon Set', 'Kitchen Tools', 120, '/products/wooden-spoons.svg', 'Set of 5 beech spoons'],
            ['Saffron', 'Spices', 300, '/products/saffron.svg', 'Premium saffron, 2 g'],
            ['Cumin', 'Spices', 45, '/products/cumin.svg', 'Ground cumin, 100 g'],
            ['Chicken Pesto Pasta', 'Ready Meals', 180, '/products/pesto-pasta.svg', 'Basil pesto with grilled chicken'],
            ['Margherita Pizza', 'Ready Meals', 220, '/products/pizza.svg', 'Stone-baked, 30 cm'],
            ['Chef Jacket', 'Uniforms', 650, '/products/chef-jacket.svg', 'White cotton, all sizes'],
            ['Chef Hat', 'Uniforms', 90, '/products/chef-hat.svg', 'Classic toque'],
            ['Starter Knife Kit', 'Knife Kits', 1200, '/products/starter-knife-kit.svg', '3 knives + roll bag'],
            ['Pro Knife Kit', 'Knife Kits', 2500, '/products/pro-knife-kit.svg', '7 knives + sharpener'],
        ];

        foreach ($products as [$name, $category, $price, $image, $description]) {
            Product::create(compact('name', 'category', 'price', 'image', 'description'));
        }
    }
}
