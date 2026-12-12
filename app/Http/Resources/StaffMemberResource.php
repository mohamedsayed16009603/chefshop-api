<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Same field names as the Angular Staff interface (features/payroll/payroll-data.ts),
// plus netPay calculated by the server.
class StaffMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'job' => $this->job,
            'baseSalary' => (float) $this->base_salary,
            'allowances' => (float) $this->allowances,
            'deductions' => (float) $this->deductions,
            'netPay' => $this->netPay(),
        ];
    }
}
