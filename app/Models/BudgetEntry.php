<?php

namespace App\Models;

use Database\Factories\BudgetEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Member 4 - Budget
class BudgetEntry extends Model
{
    /** @use HasFactory<BudgetEntryFactory> */
    use HasFactory;

    // The same departments as the Angular budget page.
    public const DEPARTMENTS = ['Kitchen', 'Catering', 'Store'];

    public const TYPES = ['income', 'expense'];

    protected $fillable = ['department', 'type', 'description', 'amount', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
