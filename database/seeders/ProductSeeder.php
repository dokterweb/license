<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::updateOrCreate(
            ['code' => 'HPP-APP'],
            [
                'name' => 'Kalkulator HPP Makanan',
                'is_active' => true,
            ]
        );
    }
}