<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with example accounts, settings, and sample relational workspace data.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('12341234');

        $admin = User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Savior Admin',
                'password' => $defaultPassword,
                'role' => 'admin',
                'pic_user' => 'ADM-001',
                'manager_id' => null,
            ]
        );

        $kabayan = User::updateOrCreate(
            ['email' => 'kabayan@gmail.com'],
            [
                'name' => 'Kabayan',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'ADM-002',
                'manager_id' => null,
            ]
        );

        $saviorManager = User::updateOrCreate(
            ['email' => 'saviormanager@gmail.com'],
            [
                'name' => 'Savior Manager',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'MGR-001',
                'manager_id' => null,
            ]
        );

        $fikri = User::updateOrCreate(
            ['email' => 'fikri@gmail.com'],
            [
                'name' => 'Fiqri Firdaus',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'MGR-002',
                'manager_id' => null,
            ]
        );

        $manager = $fikri;

        $dava = User::updateOrCreate(
            ['email' => 'dava@gmail.com'],
            [
                'name' => 'Dava Ardiansyah',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-001',
                'manager_id' => $manager->id,
            ]
        );

        $radit = User::updateOrCreate(
            ['email' => 'radit@gmail.com'],
            [
                'name' => 'Radit Putra Rahmadam',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-002',
                'manager_id' => $manager->id,
            ]
        );

        $waqqir = User::updateOrCreate(
            ['email' => 'waqqir@gmail.com'],
            [
                'name' => 'Waqqir Humaid Al Qais',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-003',
                'manager_id' => $manager->id,
            ]
        );

        $arka = User::updateOrCreate(
            ['email' => 'arka@gmail.com'],
            [
                'name' => 'Arka alrino arrafi',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-004',
                'manager_id' => $manager->id,
            ]
        );

        $rafly = User::updateOrCreate(
            ['email' => 'rafly@gmail.com'],
            [
                'name' => 'Rafly Sodri',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-005',
                'manager_id' => $manager->id,
            ]
        );

        $matinu = User::updateOrCreate(
            ['email' => 'matinu@gmail.com'],
            [
                'name' => 'Ahmad Matiinu Solihin',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-006',
                'manager_id' => $manager->id,
            ]
        );

        $staff = $dava;

        $users = [
            $admin,
            $kabayan,
            $saviorManager,
            $fikri,
            $dava,
            $radit,
            $waqqir,
            $arka,
            $rafly,
            $matinu,
        ];

        foreach ($users as $u) {
            UserSetting::firstOrCreate(['user_id' => $u->id], UserSetting::defaults());
        }

        $defaultSettings = [
            [
                'setting_key' => 'workspace_name',
                'setting_label' => 'Nama Workspace',
                'setting_value' => 'Nova Workspace',
                'setting_group' => 'general',
                'description' => 'Nama resmi workspace yang tampil pada laporan dan header aplikasi.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'project_code_prefix',
                'setting_label' => 'Prefix Kode Project',
                'setting_value' => 'PRJ',
                'setting_group' => 'project',
                'description' => 'Awalan kode otomatis saat membuat project baru.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'client_code_prefix',
                'setting_label' => 'Prefix Kode Client',
                'setting_value' => 'CL',
                'setting_group' => 'project',
                'description' => 'Awalan kode otomatis saat membuat client baru.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'default_meeting_location',
                'setting_label' => 'Lokasi Meeting Default',
                'setting_value' => 'Online / Ruang Rapat Utama',
                'setting_group' => 'general',
                'description' => 'Saran lokasi awal saat membuat Minutes of Meeting baru.',
                'is_system' => false,
            ],
            [
                'setting_key' => 'supabase_pooler_mode',
                'setting_label' => 'Mode Pooler Supabase',
                'setting_value' => 'Session Pooler (Port 5432)',
                'setting_group' => 'supabase',
                'description' => 'Konfigurasi pooler PostgreSQL aktif pada server Supabase.',
                'is_system' => true,
            ],
        ];

        foreach ($defaultSettings as $item) {
            AppSetting::firstOrCreate(
                ['setting_key' => $item['setting_key']],
                array_merge($item, ['updated_by' => $admin->id])
            );
        }
    }
}