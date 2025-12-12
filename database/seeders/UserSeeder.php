<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'role_id' => 1, 
            'password' => Hash::make('123456789'),
        ]);
        User::create([
            'name' => 'pharmacy',
            'email' => 'pharmacy@gmail.com',
            'location' => 'Damascuse',
            'role_id' => 2, 
            'password' => Hash::make('123456789'),
        ]);
        User::create([
            'name' => 'company',
            'email' => 'company@gmail.com',
            'role_id' => 3, 
            'password' => Hash::make('123456789'),
        ]);
    }
}
