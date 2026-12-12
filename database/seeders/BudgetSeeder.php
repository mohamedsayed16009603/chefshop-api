<?php

namespace Database\Seeders;

use App\Models\Budget;
use Illuminate\Database\Seeder;

// Member 4 - Budget: demo data for 2026 so the charts have something to show.
// Fixed numbers (no random) so everyone sees the same charts.
class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        // planned amount per month for each category (EGP)
        $planned = [
            'Ingredients' => 12000,
            'Equipment' => 5000,
            'Salaries' => 30000,
            'Utilities' => 3000,
            'Marketing' => 2000,
            'Maintenance' => 1500,
        ];

        // how much of the plan was spent, in percent, month by month (Jan-Dec)
        $usage = [
            'Ingredients' => [92, 88, 95, 101, 97, 90, 94, 110, 96, 93, 99, 85],
            'Equipment' => [40, 120, 60, 30, 75, 80, 50, 45, 130, 70, 65, 55],
            'Salaries' => [100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100],
            'Utilities' => [85, 90, 95, 105, 115, 125, 130, 128, 110, 95, 88, 90],
            'Marketing' => [50, 60, 100, 80, 70, 65, 90, 120, 140, 75, 60, 95],
            'Maintenance' => [20, 30, 110, 40, 25, 60, 35, 30, 150, 45, 40, 30],
        ];

        foreach ($planned as $category => $amount) {
            foreach ($usage[$category] as $index => $percent) {
                Budget::create([
                    'category' => $category,
                    'year' => 2026,
                    'month' => $index + 1,
                    'planned' => $amount,
                    'spent' => round($amount * $percent / 100, 2),
                ]);
            }
        }
    }
}
