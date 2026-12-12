<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            ['admin', 'Head Chef Admin', 'admin', 'admin123'],
            ['accountant', 'Alex Accountant', 'accountant', 'acc123'],
            ['student', 'Sam Student', 'student', 'stud123'],
        ];

        foreach ($accounts as [$username, $name, $role, $password]) {
            // The model's "hashed" cast hashes the password automatically.
            $user = User::create([
                'username' => $username,
                'name' => $name,
                'email' => "{$username}@chefshop.test",
                'password' => $password,
                'role' => $role,
                'card_last4' => '4242',
                'card_holder' => $name,
            ]);

            $user->markEmailAsVerified(); // demo accounts are already confirmed
        }

        $this->call(ProductSeeder::class); // Member 2 - Store
        $this->call(BudgetSeeder::class);  // Member 4 - Budget
        $this->call(FeeSeeder::class);     // Member 3 - Fees
        $this->call(PayrollSeeder::class); // Member 3 - Payroll
    }
}