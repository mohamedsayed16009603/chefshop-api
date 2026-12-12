<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Member 4 - Budget: one row = one income or expense of a department
// (the same fields as the Milestone 1 budget page).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_entries', function (Blueprint $table) {
            $table->id();
            $table->enum('department', ['Kitchen', 'Catering', 'Store']);
            $table->enum('type', ['income', 'expense']);
            $table->string('description', 255);
            $table->decimal('amount', 10, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['department', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_entries');
    }
};
