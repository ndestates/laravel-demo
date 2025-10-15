<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    // Updated fillable array to match database schema
    protected $fillable = [
        'name',
        'description',
        'price',
        'stock_quantity',
        'sku',
        'is_active',
    ];
}
