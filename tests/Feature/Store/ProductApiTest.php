<?php

namespace Tests\Feature\Store;

use App\Models\Product;
use Database\Seeders\ProductSeeder;

class ProductApiTest extends StoreTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/products')->assertStatus(401);
    }

    public function test_accountant_gets_403(): void
    {
        $this->loginAs('accountant');
        $this->getJson('/api/products')->assertStatus(403);
    }

    public function test_student_can_list_all_products(): void
    {
        $this->loginAs('student');

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(10, 'products')
            ->assertJsonPath('products.0.name', 'Chef Frying Pan')
            ->assertJsonPath('products.0.price', 450);
    }

    public function test_products_can_be_filtered_by_category(): void
    {
        $this->loginAs('student');

        $this->getJson('/api/products?category=Spices')
            ->assertOk()
            ->assertJsonCount(2, 'products');
    }

    public function test_unknown_product_gives_404(): void
    {
        $this->loginAs('student');
        $this->getJson('/api/products/999')->assertStatus(404);
    }

    public function test_admin_can_create_a_product(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/products', [
            'name' => 'Paprika',
            'category' => 'Spices',
            'price' => 60,
            'description' => 'Sweet paprika, 100 g',
        ])
            ->assertCreated()
            ->assertJsonPath('product.name', 'Paprika');

        $this->assertDatabaseHas('products', ['name' => 'Paprika']);
    }

    public function test_create_product_validates_the_category(): void
    {
        $this->loginAs('admin');

        $this->postJson('/api/products', ['name' => 'Pan', 'category' => 'Cars', 'price' => 10])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
    }

    public function test_student_cannot_create_a_product(): void
    {
        $this->loginAs('student');

        $this->postJson('/api/products', ['name' => 'Pan', 'category' => 'Spices', 'price' => 10])
            ->assertStatus(403);
    }

    public function test_admin_can_update_and_delete_a_product(): void
    {
        $this->loginAs('admin');
        $product = Product::first();

        $this->putJson("/api/products/{$product->id}", ['price' => 500])
            ->assertOk()
            ->assertJsonPath('product.price', 500);

        $this->deleteJson("/api/products/{$product->id}")->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
