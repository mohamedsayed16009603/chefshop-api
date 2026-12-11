<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\SessionCart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Member 2 - Store: the cart, kept in a server-side session (bonus).
class CartController extends Controller
{
    // GET /api/cart
    public function show(Request $request): JsonResponse
    {
        return response()->json(['cart' => (new SessionCart($request))->toArray()]);
    }

    // POST /api/cart/items   { productId, quantity? }
    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productId' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = new SessionCart($request);
        $cart->add($data['productId'], $data['quantity'] ?? 1);

        $name = Product::find($data['productId'])->name;

        return response()->json(['message' => "{$name} added to cart.", 'cart' => $cart->toArray()]);
    }

    // PUT /api/cart/items/{product}   { quantity }   (0 removes the line)
    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart = new SessionCart($request);
        $cart->set($product->id, $data['quantity']);

        return response()->json(['message' => 'Cart updated.', 'cart' => $cart->toArray()]);
    }

    // DELETE /api/cart/items/{product}
    public function remove(Request $request, Product $product): JsonResponse
    {
        $cart = new SessionCart($request);
        $cart->remove($product->id);

        return response()->json(['message' => "{$product->name} removed from cart.", 'cart' => $cart->toArray()]);
    }

    // DELETE /api/cart
    public function clear(Request $request): JsonResponse
    {
        $cart = new SessionCart($request);
        $cart->clear();

        return response()->json(['message' => 'Cart cleared.', 'cart' => $cart->toArray()]);
    }
}
