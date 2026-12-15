<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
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

        $manager = User::updateOrCreate(
            ['email' => 'kabayan@gmail.com'],
            [
                'name' => 'Kabayan',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'ADM-002',
                'manager_id' => null,
            ]
        );

        $manager = User::updateOrCreate(
            ['email' => 'saviormanager@gmail.com'],
            [
                'name' => 'Savior Manager',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'MGR-001',
                'manager_id' => null,
            ]
        );

        $manager = User::updateOrCreate(
            ['email' => 'fikri@gmail.com'],
            [
                'name' => 'Fiqri Firdaus',
                'password' => $defaultPassword,
                'role' => 'manager',
                'pic_user' => 'MGR-002',
                'manager_id' => null,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'dava@gmail.com'],
            [
                'name' => 'Dava Ardiansyah',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-001',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'radit@gmail.com'],
            [
                'name' => 'Radit Putra Rahmadam',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-002',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'waqqir@gmail.com'],
            [
                'name' => 'Waqqir Humaid Al Qais',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-003',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'radit@gmail.com'],
            [
                'name' => 'Radit Putra Rahmadam',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-001',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'arka@gmail.com'],
            [
                'name' => 'Arka alrino arrafi',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-004',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'rafly@gmail.com'],
            [
                'name' => 'Rafly Sodri',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-005',
                'manager_id' => $manager->id,
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'matinu@gmail.com'],
            [
                'name' => 'Ahmad Matiinu Solihin',
                'password' => $defaultPassword,
                'role' => 'staff',
                'pic_user' => 'STF-006',
                'manager_id' => $manager->id,
            ]
        );

        foreach ([$admin, $manager, $staff] as $u) {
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

        if (Client::count() === 0) {
            $client1 = Client::create([
                'client_code' => 'CL-001',
                'client_name' => 'PT Nusantara Digital',
                'client_type' => 'Swasta',
                'pic_name' => 'Budi Santoso',
                'email' => 'budi@nusantaradigital.id',
                'phone' => '081234567890',
                'address' => 'Jl. Jenderal Sudirman Kav. 52, Jakarta Selatan',
                'status' => 'active',
            ]);

            $client2 = Client::create([
                'client_code' => 'CL-002',
                'client_name' => 'Dinas Komunikasi & Informatika',
                'client_type' => 'Pemerintah',
                'pic_name' => 'Siti Rahmawati',
                'email' => 'siti@kominfo.go.id',
                'phone' => '081398765432',
                'address' => 'Jl. Merdeka Barat No. 9, Jakarta Pusat',
                'status' => 'active',
            ]);

            if (Project::count() === 0) {
                $year = date('Y');
                $project1 = Project::create([
                    'project_code' => "PRJ-{$year}-001",
                    'project_name' => 'Portal Layanan Terpadu Nova',
                    'client_id' => $client1->id,
                    'description' => 'Pengembangan portal layanan terpadu dan dashboard monitoring real-time.',
                    'start_date' => now()->subDays(14)->toDateString(),
                    'end_date' => now()->addMonths(2)->toDateString(),
                    'status' => 'running',
                    'phase' => 'pelaksanaan',
                    'project_type' => 'Web Application',
                    'priority' => 'high',
                    'progress' => 50,
                    'created_by' => $manager->id,
                    'updated_by' => $manager->id,
                    'pic_client' => $client1->pic_name,
                    'pic_internal' => $manager->pic_user,
                ]);

                $project2 = Project::create([
                    'project_code' => "PRJ-{$year}-002",
                    'project_name' => 'Sistem Arsip & Notulensi Digital',
                    'client_id' => $client2->id,
                    'description' => 'Digitalisasi arsip dokumen rapat dan laporan kinerja instansi.',
                    'start_date' => now()->subDays(5)->toDateString(),
                    'end_date' => now()->addMonths(3)->toDateString(),
                    'status' => 'planning',
                    'phase' => 'pra',
                    'project_type' => 'Enterprise System',
                    'priority' => 'medium',
                    'progress' => 0,
                    'created_by' => $admin->id,
                    'updated_by' => $admin->id,
                    'pic_client' => $client2->pic_name,
                    'pic_internal' => $admin->pic_user,
                ]);

                if (ProjectTask::count() === 0) {
                    ProjectTask::create([
                        'project_id' => $project1->id,
                        'nama' => 'Integrasi Database & Autentikasi',
                        'note' => 'Menghubungkan seluruh modul CRUD dengan Supabase PostgreSQL.',
                        'deadline' => now()->addDays(7)->toDateString(),
                        'status' => 'completed',
                        'phase' => 'pelaksanaan',
                        'user_id' => $staff->id,
                        'updated_by' => $manager->id,
                    ]);

                    ProjectTask::create([
                        'project_id' => $project1->id,
                        'nama' => 'Finalisasi UI & Uji Fungsional',
                        'note' => 'Validasi tampilan sesuai desain Nova UI v2 dan uji end-to-end.',
                        'deadline' => now()->addDays(14)->toDateString(),
                        'status' => 'running',
                        'phase' => 'pelaksanaan',
                        'user_id' => $staff->id,
                        'updated_by' => $manager->id,
                    ]);

                    ProjectTask::create([
                        'project_id' => $project2->id,
                        'nama' => 'Penyusunan Kebutuhan Sistem',
                        'note' => 'Analisis alur dokumen dan struktur arsip instansi.',
                        'deadline' => now()->addDays(10)->toDateString(),
                        'status' => 'planning',
                        'phase' => 'pra',
                        'user_id' => $staff->id,
                        'updated_by' => $admin->id,
                    ]);
                }

                if (MinutesOfMeeting::count() === 0) {
                    MinutesOfMeeting::create([
                        'project_id' => $project1->id,
                        'meeting_date' => now()->toDateString(),
                        'meeting_time' => '10:00:00',
                        'location' => 'Online / Ruang Rapat Utama',
                        'topic' => 'Kickoff & Review Arsitektur Database Supabase',
                        'category' => 'notulensi',
                        'participants' => '<ul><li>Savior Admin</li><li>Savior Manager</li><li>Savior Staff</li><li>Budi Santoso</li></ul>',
                        'discussion_result' => '<p>Menyetujui skema relasi tabel Supabase serta jadwal implementasi modul CRUD dan pelaporan.</p>',
                        'developer_tasks' => [
                            ['task' => 'Setup & verifikasi seluruh endpoint CRUD', 'deadline' => now()->addDays(5)->toDateString(), 'case_code' => 'DEV-01', 'status' => 'pending'],
                        ],
                        'client_tasks' => [
                            ['task' => 'Konfirmasi daftar PIC & dokumen kontrak', 'deadline' => now()->addDays(3)->toDateString(), 'status' => 'pending'],
                        ],
                        'attachments' => [],
                        'note' => 'Tindak lanjut dibahas pada rapat evaluasi minggu depan.',
                        'created_by' => $manager->id,
                    ]);
                }
            }
        }
    }
}
