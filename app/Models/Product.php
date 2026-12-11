<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    // The same 5 categories as the Angular filter buttons.
    public const CATEGORIES = ['Kitchen Tools', 'Spices', 'Ready Meals', 'Uniforms', 'Knife Kits'];

    protected $fillable = ['name', 'category', 'price', 'image', 'description'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }
}
