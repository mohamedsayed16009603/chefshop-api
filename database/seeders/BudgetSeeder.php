<?php

namespace Database\Seeders;

use App\Models\BudgetEntry;
use Illuminate\Database\Seeder;

// Member 4 - Budget: the same 8 entries the Angular budget page showed in Milestone 1.
class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['Kitchen', 'income', 'Ready meals sold', 18000],
            ['Kitchen', 'expense', 'Ingredients', 9500],
            ['Kitchen', 'expense', 'Gas and electricity', 2200],
            ['Catering', 'income', 'Wedding event', 25000],
            ['Catering', 'expense', 'Event ingredients', 11000],
            ['Catering', 'expense', 'Transport', 3000],
            ['Store', 'income', 'Knife kits and uniforms', 14000],
            ['Store', 'expense', 'Stock purchase', 8000],
        ];

        foreach ($entries as [$department, $type, $description, $amount]) {
            BudgetEntry::create(compact('department', 'type', 'description', 'amount'));
        }
    }
}
