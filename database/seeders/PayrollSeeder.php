<?php

namespace Database\Seeders;

use App\Models\StaffMember;
use Illuminate\Database\Seeder;

// Member 3 - Payroll: the same 3 staff members the Milestone 1 payroll page showed.
class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            ['Chef Omar Nabil', 'Chef', 15000, 3000, 1500],
            ['Chef Laila Fathy', 'Chef', 14000, 2000, 1200],
            ['Hany Samir', 'Shop staff', 8000, 500, 600],
        ];

        foreach ($staff as [$name, $job, $salary, $allowances, $deductions]) {
            StaffMember::create([
                'name' => $name,
                'job' => $job,
                'base_salary' => $salary,
                'allowances' => $allowances,
                'deductions' => $deductions,
            ]);
        }
    }
}
