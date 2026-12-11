<?php

namespace Tests\Feature\Store;

use App\Models\Product;

class CartApiTest extends StoreTestCase
{
    public function test_cart_starts_empty(): void
    {
        $this->loginAs('student');

        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('cart.count', 0)
            ->assertJsonPath('cart.items', []);
    }

    public function test_adding_the_same_product_twice_increases_the_quantity(): void
    {
        $this->loginAs('student');
        $pan = Product::factory()->create(['price' => 450]);

        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $pan->id]))->assertOk();
        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $pan->id]))->assertOk();

        $this->getJson('/api/cart')
            ->assertJsonCount(1, 'cart.items')
            ->assertJsonPath('cart.items.0.quantity', 2)
            ->assertJsonPath('cart.total', 900);
    }

    public function test_total_uses_the_database_price_not_the_browser(): void
    {
        $this->loginAs('student');
        $saffron = Product::factory()->create(['price' => 300]);

        // a "price" sent by the browser is simply ignored
        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $saffron->id, 'price' => 1]));

        $this->getJson('/api/cart')->assertJsonPath('cart.total', 300);
    }

    public function test_quantity_can_be_changed_and_line_removed(): void
    {
        $this->loginAs('student');
        $a = Product::factory()->create(['price' => 100]);
        $b = Product::factory()->create(['price' => 50]);

        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $a->id]));
        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $b->id]));

        $this->keepSession($this->putJson("/api/cart/items/{$a->id}", ['quantity' => 3]))
            ->assertJsonPath('cart.total', 350);

        $this->keepSession($this->deleteJson("/api/cart/items/{$b->id}"))
            ->assertJsonCount(1, 'cart.items')
            ->assertJsonPath('cart.total', 300);

        $this->keepSession($this->deleteJson('/api/cart'))->assertJsonPath('cart.count', 0);
    }

    public function test_adding_an_unknown_product_gives_422(): void
    {
        $this->loginAs('student');

        $this->postJson('/api/cart/items', ['productId' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['productId']);
    }

    public function test_guest_cannot_use_the_cart(): void
    {
        $this->getJson('/api/cart')->assertStatus(401);
    }
}
