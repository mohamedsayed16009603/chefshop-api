<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'customerName' => $this->customer_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'paymentMethod' => $this->payment_method,
            'total' => (float) $this->total,
            'status' => $this->status,
            'createdAt' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'productId' => $item->product_id,
                'name' => $item->product_name,
                'unitPrice' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'lineTotal' => (float) $item->unit_price * $item->quantity,
            ])->values()),
        ];
    }
}
