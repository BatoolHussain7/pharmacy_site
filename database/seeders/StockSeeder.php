<?php

namespace Database\Seeders;

use App\Models\Stock;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Stock::create([

            'pharmacy_id' => 2,
            'drug_id' => 1,
            'quantity' => '10',
            'price' => '300',
        ]);
    }
}
