<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        User::factory()->create([
            'name' => 'Waqqir humaid al qais',
            'email' => 'waqqirhumaid1@gmail.com',
            'password' => bcrypt('waqqir2101'),
            'role' => 'admin',
            'pic_user' => 'WQWQWQ',
        ]);

        User::factory()->create([
            'name' => 'Radit Hidayat',
            'email' => 'radit@gmail.com',
            'password' => bcrypt('waqqir2101'),
            'role' => 'manager',
            'pic_user' => 'RADITT',
        ]);

        User::factory()->create([
            'name' => 'Agung Arya',
            'email' => 'agung@gmail.com',
            'password' => bcrypt('waqqir2101'),
            'role' => 'staff',
            'pic_user' => 'GUGUGAGA',
        ]);
    }
}
