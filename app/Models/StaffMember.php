<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Member 3 - Payroll
class StaffMember extends Model
{
    public const JOBS = ['Chef', 'Shop staff'];

    protected $fillable = ['name', 'job', 'base_salary', 'allowances', 'deductions'];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'allowances' => 'decimal:2',
            'deductions' => 'decimal:2',
        ];
    }

    /** Net pay = base salary + allowances - deductions (always calculated on the server). */
    public function netPay(): float
    {
        return round((float) $this->base_salary + (float) $this->allowances - (float) $this->deductions, 2);
    }
}
