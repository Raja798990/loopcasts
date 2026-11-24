<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_four_products_in_cents(): void
    {
        $this->seed(ProductSeeder::class);

        $this->assertSame(4, Product::count());
        $this->assertSame(14900, Product::where('code', 'yearly')->first()->price_cents);
    }

    public function test_running_it_twice_creates_no_duplicates(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertSame(4, Product::count());
    }
}
