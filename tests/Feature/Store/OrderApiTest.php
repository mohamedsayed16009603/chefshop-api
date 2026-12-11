<?php

namespace Tests\Feature\Store;

use App\Models\Order;
use App\Models\Product;

class OrderApiTest extends StoreTestCase
{
    private array $checkout = [
        'customerName' => 'Sam Student',
        'phone' => '01012345678',
        'address' => '12 Tahrir St, Cairo',
        'paymentMethod' => 'cash',
    ];

    public function test_checkout_turns_the_cart_into_an_order(): void
    {
        $student = $this->loginAs('student');
        $pan = Product::factory()->create(['name' => 'Pan', 'price' => 450]);
        $cumin = Product::factory()->create(['name' => 'Cumin', 'price' => 45]);

        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $pan->id]));
        $this->keepSession($this->postJson('/api/cart/items', ['productId' => $cumin->id, 'quantity' => 2]));

        $this->keepSession($this->postJson('/api/orders', $this->checkout))
            ->assertCreated()
            ->assertJsonPath('order.total', 540)
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonCount(2, 'order.items');

        $this->assertDatabaseHas('orders', ['user_id' => $student->id, 'total' => 540]);
        $this->assertDatabaseCount('order_items', 2);

        // the cart is emptied after checkout
        $this->getJson('/api/cart')->assertJsonPath('cart.count', 0);
    }

    public function test_checkout_with_an_empty_cart_gives_422(): void
    {
        $this->loginAs('student');

        $this->postJson('/api/orders', $this->checkout)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Your cart is empty.');
    }

    public function test_checkout_validates_the_phone(): void
    {
        $this->loginAs('student');

        $this->postJson('/api/orders', [...$this->checkout, 'phone' => '123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_student_sees_only_own_orders(): void
    {
        $other = $this->makeUser('student');
        $otherOrder = $this->makeOrder($other->id);

        $me = $this->loginAs('student');
        $this->makeOrder($me->id);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1, 'orders');
        $this->getJson("/api/orders/{$otherOrder->id}")->assertStatus(403);
    }

    public function test_admin_sees_all_orders_and_can_change_status(): void
    {
        $order = $this->makeOrder($this->makeUser('student')->id);
        $this->makeOrder($this->makeUser('student')->id);

        $this->loginAs('admin');

        $this->getJson('/api/orders')->assertJsonCount(2, 'orders');
        $this->putJson("/api/orders/{$order->id}", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('order.status', 'delivered');
    }

    public function test_student_cannot_change_status_or_delete(): void
    {
        $me = $this->loginAs('student');
        $order = $this->makeOrder($me->id);

        $this->putJson("/api/orders/{$order->id}", ['status' => 'delivered'])->assertStatus(403);
        $this->deleteJson("/api/orders/{$order->id}")->assertStatus(403);
    }

    public function test_admin_can_delete_an_order(): void
    {
        $order = $this->makeOrder($this->makeUser('student')->id);
        $this->loginAs('admin');

        $this->deleteJson("/api/orders/{$order->id}")->assertOk();
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    private function makeOrder(int $userId): Order
    {
        return Order::create([
            'user_id' => $userId,
            'customer_name' => 'Test',
            'phone' => '01000000000',
            'address' => 'Somewhere 1',
            'payment_method' => 'cash',
            'total' => 100,
        ]);
    }
}
