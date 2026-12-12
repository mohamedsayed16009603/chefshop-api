<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Same field names as the Angular Invoice interface (features/fees/fees-data.ts).
class FeeInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'studentUsername' => $this->student?->username,
            'studentName' => $this->student?->name,
            'module' => $this->module,
            'amount' => (float) $this->amount,
            'dueDate' => $this->due_date?->format('Y-m-d'),
            'status' => $this->status,
            'paidOn' => $this->paid_on?->format('Y-m-d'),
        ];
    }
}
