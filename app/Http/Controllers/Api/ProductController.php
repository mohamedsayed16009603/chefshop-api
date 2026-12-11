<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Member 2 - Store: products CRUD.
// Read = admin + student. Create / update / delete = admin only (see routes/api.php).
class ProductController extends Controller
{
    // GET /api/products?category=Spices
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['nullable', Rule::in(Product::CATEGORIES)],
        ]);

        $products = Product::query()
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->orderBy('id')
            ->get();

        return response()->json([
            'products' => ProductResource::collection($products)->resolve(),
            'categories' => Product::CATEGORIES,
        ]);
    }

    // GET /api/products/{id}
    public function show(Product $product): JsonResponse
    {
        return response()->json(['product' => (new ProductResource($product))->resolve()]);
    }

    // POST /api/products
    public function store(Request $request): JsonResponse
    {
        $product = Product::create($this->validated($request));

        return response()->json([
            'message' => 'Product added.',
            'product' => (new ProductResource($product))->resolve(),
        ], 201);
    }

    // PUT /api/products/{id}
    public function update(Request $request, Product $product): JsonResponse
    {
        $product->update($this->validated($request, partial: true));

        return response()->json([
            'message' => 'Product updated.',
            'product' => (new ProductResource($product->fresh()))->resolve(),
        ]);
    }

    // DELETE /api/products/{id}
    public function destroy(Product $product): JsonResponse
    {
        $product->delete(); // old orders keep the name + price (copied into order_items)

        return response()->json(['message' => 'Product deleted.']);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'min:2', 'max:100'],
            'category' => [$required, Rule::in(Product::CATEGORIES)],
            'price' => [$required, 'numeric', 'min:1', 'max:100000'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
    }
}
