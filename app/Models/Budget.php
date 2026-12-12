<?php

namespace App\Models;

use Database\Factories\BudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Member 4 - Budget
class Budget extends Model
{
    /** @use HasFactory<BudgetFactory> */
    use HasFactory;

    public const CATEGORIES = ['Ingredients', 'Equipment', 'Salaries', 'Utilities', 'Marketing', 'Maintenance'];

    public const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    protected $fillable = ['category', 'year', 'month', 'planned', 'spent', 'notes', 'created_by'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'planned' => 'decimal:2',
            'spent' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
