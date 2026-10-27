<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Prices in cents, excl. VAT (handbook ch. 1).
     */
    public function run(): void
    {
        $products = [
            ['code' => 'monthly', 'name' => 'Monthly subscription', 'price_cents' => 1500],
            ['code' => 'yearly', 'name' => 'Yearly subscription', 'price_cents' => 14900],
            ['code' => 'team', 'name' => 'Team licence', 'price_cents' => 59900],
            ['code' => 'single', 'name' => 'Single course', 'price_cents' => 3900],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['code' => $product['code']], $product);
        }
    }
}
