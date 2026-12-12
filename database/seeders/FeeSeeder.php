<?php

namespace Database\Seeders;

use App\Models\FeeInvoice;
use App\Models\User;
use Illuminate\Database\Seeder;

// Member 3 - Fees: the same 4 invoices the Milestone 1 fees page showed.
// Mona and Karim are extra demo students (login: mona / stud123, karim / stud123).
class FeeSeeder extends Seeder
{
    public function run(): void
    {
        $students = [
            'student' => 'Sam Student',
            'mona' => 'Mona Hassan',
            'karim' => 'Karim Adel',
        ];

        $ids = [];
        foreach ($students as $username => $name) {
            $user = User::firstOrCreate(
                ['username' => $username],
                [
                    'name' => $name,
                    'email' => "{$username}@chefshop.test",
                    'password' => 'stud123', // hashed by the User model
                    'role' => 'student',
                ],
            );
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            $ids[$username] = $user->id;
        }

        $invoices = [
            ['student', 'Pastry Basics', 4500, '2026-10-01', 'paid', '2026-09-28'],
            ['student', 'Knife Skills', 3000, '2026-12-01', 'unpaid', null],
            ['mona', 'Italian Cuisine', 5200, '2026-11-15', 'unpaid', null],
            ['karim', 'Food Safety', 2500, '2026-10-20', 'paid', '2026-10-18'],
        ];

        foreach ($invoices as [$username, $module, $amount, $due, $status, $paidOn]) {
            FeeInvoice::create([
                'student_id' => $ids[$username],
                'module' => $module,
                'amount' => $amount,
                'due_date' => $due,
                'status' => $status,
                'paid_on' => $paidOn,
            ]);
        }
    }
}
