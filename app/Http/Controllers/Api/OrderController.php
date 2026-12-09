<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\SessionCart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Member 2 - Store: orders CRUD.
// Students see and create only their own orders. Admin sees all, and can change status or delete.
class OrderController extends Controller
{
    // GET /api/orders
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $orders = Order::with('items')
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->get();

        return response()->json(['orders' => OrderResource::collection($orders)->resolve()]);
    }

    // POST /api/orders   (checkout: turns the session cart into an order)
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customerName' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^01[0-9]{9}$/'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'paymentMethod' => ['required', Rule::in(['cash', 'card'])],
        ], [
            'phone.regex' => 'The phone must be 11 digits and start with 01.',
        ]);

        $cart = new SessionCart($request);
        $summary = $cart->lines();

        if ($summary['count'] === 0) {
            return response()->json(['message' => 'Your cart is empty.'], 422);
        }

        // All or nothing: the order and its lines are saved together.
        $order = DB::transaction(function () use ($request, $data, $summary) {
            $order = Order::create([
                'user_id' => $request->user()->id,
                'customer_name' => $data['customerName'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'payment_method' => $data['paymentMethod'],
                'total' => $summary['total'], // calculated on the server from database prices
                'status' => 'pending',
            ]);

            foreach ($summary['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['product']->price,
                    'quantity' => $line['quantity'],
                ]);
            }

            return $order;
        });

        $cart->clear();

        return response()->json([
            'message' => "Order #{$order->id} placed successfully.",
            'order' => (new OrderResource($order->load('items')))->resolve(),
        ], 201);
    }

    // GET /api/orders/{id}
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureCanSee($request, $order);

        return response()->json(['order' => (new OrderResource($order->load('items')))->resolve()]);
    }

    // PUT /api/orders/{id}   { status }   (admin only)
    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $order->update($data);

        return response()->json([
            'message' => "Order #{$order->id} is now {$order->status}.",
            'order' => (new OrderResource($order->load('items')))->resolve(),
        ]);
    }

    // DELETE /api/orders/{id}   (admin only)
    public function destroy(Order $order): JsonResponse
    {
        $id = $order->id;
        $order->delete(); // order_items are removed too (cascade)

        return response()->json(['message' => "Order #{$id} deleted."]);
    }

    private function ensureCanSee(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user->role !== 'admin' && (int) $order->user_id !== (int) $user->id) {
            abort(response()->json(['message' => 'You do not have permission to view this order.'], 403));
        }
    }
}
