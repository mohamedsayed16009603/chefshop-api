<?php

namespace App\Support;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

/**
 * Bonus: the cart is kept in a SERVER-SIDE SESSION (Laravel session, stored in the
 * "sessions" table). The browser only holds the random session id cookie.
 *
 * Only product ids and quantities are saved. Prices are always read fresh from the
 * products table, so the user can never change a price from the browser.
 * The key includes the user id, so two accounts on the same browser never share a cart.
 */
class SessionCart
{
    public function __construct(private Request $request) {}

    private function key(): string
    {
        return 'cart.user_'.$this->request->user()->id;
    }

    /** @return array<int, int> product id => quantity */
    public function raw(): array
    {
        return $this->request->session()->get($this->key(), []);
    }

    public function add(int $productId, int $quantity): void
    {
        $cart = $this->raw();
        $cart[$productId] = min(99, ($cart[$productId] ?? 0) + $quantity);
        $this->save($cart);
    }

    public function set(int $productId, int $quantity): void
    {
        $cart = $this->raw();
        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = min(99, $quantity);
        }
        $this->save($cart);
    }

    public function remove(int $productId): void
    {
        $this->set($productId, 0);
    }

    public function clear(): void
    {
        $this->request->session()->forget($this->key());
    }

    /**
     * The cart with fresh product data from the database.
     * Products deleted by the admin in the meantime are dropped automatically.
     *
     * @return array{lines: array<int, array{product: Product, quantity: int}>, count: int, total: float}
     */
    public function lines(): array
    {
        $cart = $this->raw();
        $products = Product::whereIn('id', array_keys($cart))->get()->keyBy('id');

        $lines = [];
        $count = 0;
        $total = 0.0;
        foreach ($cart as $productId => $quantity) {
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }
            $lines[] = ['product' => $product, 'quantity' => $quantity];
            $count += $quantity;
            $total += (float) $product->price * $quantity;
        }

        return ['lines' => $lines, 'count' => $count, 'total' => round($total, 2)];
    }

    /** JSON shape that matches the Angular CartItem[] interface. */
    public function toArray(): array
    {
        $data = $this->lines();

        return [
            'items' => array_map(fn ($line) => [
                'product' => (new ProductResource($line['product']))->resolve(),
                'quantity' => $line['quantity'],
            ], $data['lines']),
            'count' => $data['count'],
            'total' => $data['total'],
        ];
    }

    private function save(array $cart): void
    {
        $this->request->session()->put($this->key(), $cart);
    }
}
