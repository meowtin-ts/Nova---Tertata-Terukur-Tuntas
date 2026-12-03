<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with example Admin, Manager, and Staff accounts.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('waqqir2101');

        User::firstOrCreate(
            ['email' => 'waqqirhumaid1@gmail.com'],
            [
                'name' => 'Waqqir humaid al qais',
                'password' => $defaultPassword,
                'role' => 'admin',
                'pic_user' => 'WQWQWQ',
                'manager_id' => null,
            ]
        );

        $manager = User::firstOrCreate(
            ['email' => 'radit@gmail.com'],
            [
                'name' => 'Radit Hidayat',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'RADITT',
                'manager_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'agung@gmail.com'],
            [
                'name' => 'Agung Arya',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'GUGUGAGA',
                'manager_id' => $manager->id,
            ]
        );
    }
}
