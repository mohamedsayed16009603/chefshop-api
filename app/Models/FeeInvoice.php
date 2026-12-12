<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Member 3 - Fees
class FeeInvoice extends Model
{
    // The same modules as the Angular fees page.
    public const MODULES = ['Pastry Basics', 'Italian Cuisine', 'Knife Skills', 'Food Safety'];

    public const STATUSES = ['unpaid', 'paid'];

    protected $fillable = ['student_id', 'module', 'amount', 'due_date', 'status', 'paid_on', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
