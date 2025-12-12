<?php

namespace Database\Seeders;

use App\Models\Drug;
use Illuminate\Database\Seeder;

class DrugSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // $drugs = ['Para', 'Ibuprofen', 'Amoxicillin', 'Aspirin', 'Cetirizine'];
        // foreach ($drugs as $drug) {
        //     Drug::create([
        //         'name' => $drug,
        //         'price'=>'300',
        //         'user_id' => '1',

        //     ]);
        // }
        $drugs = [
            'Paracetamol' => 300,
            'Ibuprofen' => 250,
            'Amoxicillin' => 150,
            'Aspirin' => 200,
            'Cetirizine' => 100,
        ];
           $drugImages = [
    'Paracetamol' => 'photo/paracetamol.jpg',
    'Ibuprofen'  => 'photo/ibuprofen.jpg',
    'Amoxicillin'=> 'photo/amoxicillin.jpg',
    'Aspirin'    => 'photo/aspirin.jpg',
    'Cetirizine' => 'photo/cetirizine.jpg',
];

        
        foreach ($drugs as $name => $price) {
            Drug::create([
                'name' => $name,
                'price' => $price,
                'user_id' => 3,
                'image' => $drugImages[$name],
            ]);
        }
    }
}
