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
     * Seed the internal clan roster (1 manager + 7 staff) and default settings.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('12341234');

        $fikri = User::updateOrCreate(
            ['email' => 'fiqri@gmail.com'],
            [
                'name' => 'Fiqri Firdaus',
                'password' => $defaultPassword,
                'role' => 'manager',
                'category' => null,
                'pic_user' => 'Fiqri Firdaus',
                'manager_id' => null,
            ]
        );

        $members = [
            ['email' => 'dava@gmail.com', 'name' => 'Dava Ardiansyah', 'category' => 'backend'],
            ['email' => 'radit@gmail.com', 'name' => 'Radit Putra Rahmadam', 'category' => 'backend'],
            ['email' => 'arfa@gmail.com', 'name' => 'Muhammad Arfa Nurhalim', 'category' => 'backend'],
            ['email' => 'waqqir@gmail.com', 'name' => 'Waqqir Humaid Al Qais', 'category' => 'frontend'],
            ['email' => 'arka@gmail.com', 'name' => 'Arka alrino arrafi', 'category' => 'frontend'],
            ['email' => 'matiinu@gmail.com', 'name' => 'Ahmad Matiinu Solihin', 'category' => 'frontend'],
            ['email' => 'rafly@gmail.com', 'name' => 'Rafly Sodri', 'category' => 'fullstack'],
        ];

        $users = [$fikri];

        foreach ($members as $member) {
            $users[] = User::updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'password' => $defaultPassword,
                    'role' => 'staff',
                    'category' => $member['category'],
                    'pic_user' => $member['name'],
                    'manager_id' => $fikri->id,
                ]
            );
        }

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
                array_merge($item, ['updated_by' => $fikri->id])
            );
        }

        $this->call(DemoDataSeeder::class);
    }
}
