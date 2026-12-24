<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\MomLeave;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Fills every list page with 10 realistic Bali-flavoured dummy rows.
 * Idempotent: running it twice does not duplicate data.
 */
class DemoDataSeeder extends Seeder
{
    private const CATEGORIES = ['notulensi', 'berita_acara', 'surat', 'lainnya'];

    private const PROJECT_STATUSES = ['planning', 'running', 'completed', 'cancelled'];

    private const PHASES = ['pra', 'pelaksanaan', 'pasca'];

    private const PRIORITIES = ['low', 'medium', 'high'];

    private const TICKET_TYPES = ['issue', 'request'];

    private const TICKET_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    private const TICKET_STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    private const LEAVE_STATUSES = ['pending', 'approved', 'rejected'];

    public function run(): void
    {
        $password = Hash::make('12341234');
        $manager = User::where('email', 'fiqri@gmail.com')->first();
        $staff = User::where('role', 'staff')->orderBy('id')->get();

        if (! $manager || $staff->isEmpty()) {
            return;
        }

        // 10 extra staff accounts so User Management also has a full page.
        $demoUsers = [];
        $names = [
            'I Made Surya Pratama', 'Ni Kadek Ayu Lestari', 'I Wayan Darma Putra',
            'Ni Luh Putu Wulandari', 'I Ketut Agus Saputra', 'Ni Made Rai Permata',
            'I Gede Bayu Mahendra', 'Ni Komang Sari Dewi', 'I Putu Adi Wiguna',
            'Ni Ketut Ratna Sari',
        ];
        foreach ($names as $i => $name) {
            $email = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '.', $name), '.')) . '@nova.test';
            $demoUsers[] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $password,
                    'role' => 'staff',
                    'category' => ['backend', 'frontend', 'fullstack'][$i % 3],
                    'pic_user' => $name,
                    'manager_id' => $manager->id,
                ]
            );
        }
        $allStaff = $staff->concat($demoUsers);

        foreach (User::all() as $user) {
            UserSetting::firstOrCreate(['user_id' => $user->id], UserSetting::defaults());
        }

        // 10 clients.
        $clientNames = [
            'PT Bali Wisata Mandiri', 'CV Denpasar Karya Abadi', 'PT Ubud Digital Nusantara',
            'PT Sanur Bahari Sejahtera', 'CV Gianyar Kriya Utama', 'PT Kuta Techno Logika',
            'PT Seminyak Hospitality Group', 'CV Singaraja Energi Terbarukan',
            'PT Tabanan Agro Lestari', 'CV Jimbaran Properti Bintang',
        ];
        $clients = [];
        foreach ($clientNames as $i => $name) {
            $clients[] = Client::updateOrCreate(
                ['client_code' => 'CL-2026-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'client_name' => $name,
                    'client_type' => $i % 2 === 0 ? 'Swasta' : 'Pemerintah',
                    'pic_name' => $names[$i],
                    'email' => 'kontak' . ($i + 1) . '@klien-bali.test',
                    'phone' => '0361-7200' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                    'address' => 'Jalan Raya ' . ['Denpasar', 'Ubud', 'Sanur', 'Kuta', 'Gianyar', 'Seminyak', 'Singaraja', 'Tabanan', 'Jimbaran', 'Nusa Dua'][$i] . ' No. ' . ($i + 5),
                    'status' => $i % 5 === 4 ? 'inactive' : 'active',
                ]
            );
        }

        // 10 projects, one per client.
        $projectNames = [
            'Portal Wisata Bali Terpadu', 'Aplikasi Kasir UMKM Denpasar', 'Platform Reservasi Villa Ubud',
            'Sistem Informasi Pelabuhan Sanur', 'Marketplace Kriya Gianyar', 'Dashboard Analitik Kuta',
            'Aplikasi Concierge Seminyak', 'Monitoring Energi Singaraja', 'Sistem Panen Tabanan',
            'Website Properti Jimbaran',
        ];
        $projects = [];
        foreach ($projectNames as $i => $name) {
            $projects[] = Project::updateOrCreate(
                ['project_code' => 'PRJ-2026-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'project_name' => $name,
                    'client_id' => $clients[$i]->id,
                    'description' => 'Pengembangan ' . $name . ' sesuai kebutuhan client dan jadwal proyek.',
                    'start_date' => now()->subMonths($i % 4)->startOfMonth(),
                    'end_date' => now()->addMonths(2 + ($i % 5))->endOfMonth(),
                    'status' => self::PROJECT_STATUSES[$i % count(self::PROJECT_STATUSES)],
                    'phase' => self::PHASES[$i % count(self::PHASES)],
                    'priority' => self::PRIORITIES[$i % count(self::PRIORITIES)],
                    'progress' => [0, 15, 30, 45, 60, 75, 90, 100, 25, 50][$i],
                    'pic_internal' => $names[$i],
                    'pic_client' => $allStaff[$i % $allStaff->count()]->name,
                    'is_active' => true,
                    'created_by' => $manager->id,
                    'updated_by' => $manager->id,
                ]
            );
        }

        // 10 Minutes of Meeting, rotating all categories.
        $momTopics = [
            'Kickoff Portal Wisata Bali', 'Reviu Desain Kasir UMKM', 'Sosialisasi Reservasi Villa',
            'Koordinasi Pelabuhan Sanur', 'Rencana Rilis Marketplace Kriya', 'Evaluasi Dashboard Kuta',
            'Persiapan Concierge Seminyak', 'Laporan Monitoring Energi', 'Survei Sistem Panen Tabanan',
            'Serah Terima Website Properti',
        ];
        $moms = [];
        foreach ($momTopics as $i => $topic) {
            $moms[] = MinutesOfMeeting::updateOrCreate(
                [
                    'project_id' => $projects[$i]->id,
                    'topic' => $topic,
                ],
                [
                    'category' => self::CATEGORIES[$i % count(self::CATEGORIES)],
                    'meeting_date' => now()->subDays(($i + 1) * 3)->toDateString(),
                    'meeting_time' => sprintf('%02d:30', 8 + ($i % 8)),
                    'expiry_date' => now()->addDays(15 + $i)->toDateString(),
                    'location' => ['Ruang Rapat Utama', 'Ruang Catur Muka', 'Zoom Meeting', 'Ruang Taman Ayun', 'Ruang Kuta'][$i % 5],
                    'participants' => $names,
                    'discussion_result' => 'Hasil pembahasan: ' . $topic . ' disepakati berjalan sesuai jadwal.',
                    'developer_tasks' => [['task' => 'Implementasi modul ' . ($i + 1), 'assignee' => $names[$i], 'deadline' => now()->addDays(10)->toDateString()]],
                    'client_tasks' => [['task' => 'Konfirmasi kebutuhan ' . ($i + 1), 'assignee' => $names[9 - $i], 'deadline' => now()->addDays(5)->toDateString()]],
                    'attachments' => [],
                    'note' => 'Tindak lanjut rapat ' . ($i + 1) . ' sesuai kesepakatan tim.',
                    'created_by' => $i % 2 === 0 ? $manager->id : $allStaff[$i % $allStaff->count()]->id,
                ]
            );
        }

        // 10 tickets.
        $ticketTitles = [
            'Tombol simpan tidak merespons', 'Halaman daftar client lambat dimuat',
            'Permintaan kolom baru pada laporan', 'Grafik progres tidak tampil',
            'Salah tampil tanggal pada kartu MoM', 'Tambah filter kategori pada jadwal',
            'Notifikasi tidak muncul di laci', 'Permintaan ekspor daftar project',
            'Ikon sidebar tidak terlihat', 'Perbaikan label status tiket',
        ];
        foreach ($ticketTitles as $i => $title) {
            Ticket::updateOrCreate(
                ['ticket_code' => 'TKT-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'title' => $title,
                    'description' => $title . '. Mohon ditindaklanjuti.',
                    'type' => self::TICKET_TYPES[$i % 2],
                    'priority' => self::TICKET_PRIORITIES[$i % count(self::TICKET_PRIORITIES)],
                    'status' => self::TICKET_STATUSES[$i % count(self::TICKET_STATUSES)],
                    'project_id' => $projects[$i % count($projects)]->id,
                    'created_by' => $allStaff[$i % $allStaff->count()]->id,
                    'assigned_to' => $i % 3 === 0 ? $manager->id : null,
                    'resolution_note' => self::TICKET_STATUSES[$i % count(self::TICKET_STATUSES)] === 'resolved' ? 'Sudah diperbaiki dan diverifikasi.' : null,
                    'resolved_at' => self::TICKET_STATUSES[$i % count(self::TICKET_STATUSES)] === 'resolved' ? now()->subDays($i) : null,
                ]
            );
        }

        // 10 leave requests (Izin Tidak Mengikuti MoM).
        $reasons = [
            'Sakit demam, ada surat dokter.', 'Cuti keluarga di kampung.',
            'Bentrok dengan jadwal survei lapangan.', 'Menghadiri acara adat di desa.',
            'Izin keperluan sekolah anak.', 'Perjalanan dinas ke Singaraja.',
            'Sakit kepala migrain.', 'Mengurus dokumen kependudukan.',
            'Bentrok dengan presentasi klien lain.', 'Cuti tahunan yang sudah disetujui.',
        ];
        foreach ($reasons as $i => $reason) {
            $mom = $moms[$i];
            $status = self::LEAVE_STATUSES[$i % 3];
            MomLeave::updateOrCreate(
                [
                    'user_id' => $allStaff[($i + 1) % $allStaff->count()]->id,
                    'minutes_of_meeting_id' => $mom->id,
                ],
                [
                    'project_id' => $mom->project_id,
                    'meeting_date' => $mom->meeting_date ? $mom->meeting_date->format('Y-m-d') : now()->toDateString(),
                    'reason' => $reason,
                    'status' => $status,
                    'reviewed_by' => $status === 'pending' ? null : $manager->id,
                    'review_note' => $status === 'approved' ? 'Disetujui, semoga lancar.' : ($status === 'rejected' ? 'Mohon hadir karena agenda penting.' : null),
                    'reviewed_at' => $status === 'pending' ? null : now()->subDays($i),
                ]
            );
        }

        // 10 project members (5 projects x 2 members).
        for ($i = 0; $i < 10; $i++) {
            ProjectMember::firstOrCreate(
                [
                    'project_id' => $projects[$i % 5]->id,
                    'user_id' => $allStaff[($i + 2) % $allStaff->count()]->id,
                ],
                ['role' => $i % 3 === 0 ? 'lead' : ($i % 3 === 1 ? 'developer' : 'designer')]
            );
        }

        // 10 activity log entries.
        for ($i = 0; $i < 10; $i++) {
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $manager->id,
                    'action' => 'create',
                    'subject_type' => Project::class,
                    'subject_id' => $projects[$i]->id,
                ],
                [
                    'actor_name' => $manager->name,
                    'actor_role' => $manager->role,
                    'subject_label' => $projects[$i]->project_name,
                    'project_id' => $projects[$i]->id,
                    'description' => 'Membuat project ' . $projects[$i]->project_name,
                    'ip' => '127.0.0.1',
                    'user_agent' => 'Nova',
                    'created_at' => now()->subHours($i + 1),
                ]
            );
        }

        // 10 notifications for the manager.
        for ($i = 0; $i < 10; $i++) {
            Notification::firstOrCreate(
                [
                    'user_id' => $manager->id,
                    'type' => 'project.notification',
                    'title' => 'Pembaruan pekerjaan ' . ($i + 1),
                ],
                [
                    'actor_id' => $allStaff[$i % $allStaff->count()]->id,
                    'body' => 'Ada pembaruan pada pekerjaan Anda.',
                    'url' => route('dashboard', [], false),
                    'read_at' => $i % 2 === 0 ? null : now()->subDays($i),
                ]
            );
        }
    }
}
