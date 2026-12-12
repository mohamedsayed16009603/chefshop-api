<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Member 3 - Payroll: one row = one staff member and their monthly pay
// (net pay = base salary + allowances - deductions, calculated by the server).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('job', ['Chef', 'Shop staff']);
            $table->decimal('base_salary', 10, 2);         // EGP per month
            $table->decimal('allowances', 10, 2)->default(0); // e.g. catering-event allowance
            $table->decimal('deductions', 10, 2)->default(0); // e.g. tax, absence
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_members');
    }
};
