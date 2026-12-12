<?php

namespace App\Http\Resources;

use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $planned = (float) $this->planned;
        $spent = (float) $this->spent;

        return [
            'id' => $this->id,
            'category' => $this->category,
            'year' => $this->year,
            'month' => $this->month,
            'monthLabel' => Budget::MONTH_LABELS[$this->month - 1] ?? null,
            'planned' => $planned,
            'spent' => $spent,
            'remaining' => round($planned - $spent, 2),
            'usedPercent' => $planned > 0 ? round($spent / $planned * 100, 1) : 0,
            'overBudget' => $spent > $planned,
            'notes' => $this->notes,
            'createdBy' => $this->created_by,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
