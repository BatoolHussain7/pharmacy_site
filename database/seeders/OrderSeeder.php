<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Order::create([
            'pharmacy_id' => 2,
            'drug_id' => 1,
            'stock_id' => 1,
            'quantity' => 10,
            'price' => 300,
            // 'code' => 'ORD-2025-0001',
        ]);
    }
}
