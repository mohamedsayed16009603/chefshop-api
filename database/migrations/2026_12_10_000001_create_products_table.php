<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Member 2 - Store: the products sold in the ChefShop store.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('category', 30)->index(); // Kitchen Tools, Spices, Ready Meals, Uniforms, Knife Kits
            $table->decimal('price', 10, 2);         // EGP
            $table->string('image')->nullable();     // path to the picture in the Angular app, e.g. /products/saffron.svg
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
