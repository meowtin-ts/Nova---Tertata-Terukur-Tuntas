<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\MomLeave;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DemoDataAndCrudTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * Read all parts of a streamed XLSX file.
     *
     * @return array<string, string>
     */
    private function xlsxEntries(string $content): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tmp, $content);
        $zip = new \ZipArchive();
        $zip->open($tmp);
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $entries[$name] = (string) $zip->getFromIndex($i);
        }
        $zip->close();
        @unlink($tmp);

        return $entries;
    }

    /**
     * Read header labels from the first row of an XLSX sheet.
     *
     * @return array<int, string>
     */
    private function xlsxHeaderLabels(array $entries): array
    {
        $sheet = $entries['xl/worksheets/sheet1.xml'] ?? '';
        preg_match_all('/<c r="[A-Z]+1"[^>]*><is><t[^>]*>(.*?)<\/t><\/is><\/c>/s', $sheet, $m);

        return array_map(fn ($v) => html_entity_decode($v, ENT_QUOTES | ENT_XML1, 'UTF-8'), $m[1]);
    }

    public function test_demo_seeder_fills_at_least_ten_rows_per_page(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(10, Client::count());
        $this->assertGreaterThanOrEqual(10, Project::count());
        $this->assertGreaterThanOrEqual(10, MinutesOfMeeting::count());
        $this->assertGreaterThanOrEqual(10, Ticket::count());
        $this->assertGreaterThanOrEqual(10, MomLeave::count());
        $this->assertGreaterThanOrEqual(10, ProjectMember::count());
        $this->assertGreaterThanOrEqual(10, ActivityLog::count());
        $this->assertGreaterThanOrEqual(10, Notification::count());

        // 8 core accounts + 10 demo dummy accounts.
        $this->assertGreaterThanOrEqual(10, User::where('role', 'staff')->count());
        $this->assertSame(18, User::count());

        // Seeder is idempotent.
        $this->seed(\Database\Seeders\DemoDataSeeder::class);
        $this->assertSame(10, Client::count());
        $this->assertSame(10, Project::count());
        $this->assertSame(10, Ticket::count());
        $this->assertSame(18, User::count());
    }

    public function test_crud_flow_for_clients_projects_moms_tickets_leaves_members_and_users(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff', 'manager_id' => $manager->id]);
        $client = Client::factory()->create(['client_code' => 'CL-BASE', 'client_name' => 'PT Basis']);

        // ---- Client: create, update, delete ----
        $createClient = $this->actingAs($manager)->postJson(route('client.store'), [
            'client_name' => 'PT CRUD Client',
            'client_type' => 'Swasta',
            'pic_name' => 'Budi',
            'email' => 'crud.client@example.test',
            'phone' => '0811',
            'address' => 'Denpasar',
            'status' => 'active',
        ]);
        $createClient->assertOk()->assertJsonPath('status', true);
        $clientId = $createClient->json('data.id');

        $this->actingAs($manager)->putJson(route('client.update', $clientId), [
            'client_name' => 'PT CRUD Client Ubah',
            'client_type' => 'Swasta',
            'pic_name' => 'Budi',
            'email' => 'crud.client@example.test',
            'phone' => '0811',
            'address' => 'Denpasar',
            'status' => 'inactive',
        ])->assertOk();
        $this->assertDatabaseHas('clients', ['id' => $clientId, 'client_name' => 'PT CRUD Client Ubah', 'status' => 'inactive']);

        $this->actingAs($manager)->deleteJson(route('client.destroy', $clientId))->assertOk();
        $this->assertDatabaseMissing('clients', ['id' => $clientId]);

        // ---- Project: create, update, soft delete ----
        $projectPayload = [
            'project_code' => 'PRJ-CRUD-001',
            'project_name' => 'Proyek CRUD',
            'client_id' => $client->id,
            'description' => 'Deskripsi',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addMonths(2)->format('Y-m-d'),
            'status' => 'planning',
            'phase' => 'pra',
            'priority' => 'medium',
            'progress' => 0,
        ];
        $this->actingAs($manager)->post(route('project.store'), $projectPayload)->assertRedirect();
        $project = Project::where('project_code', 'PRJ-CRUD-001')->firstOrFail();

        $this->actingAs($manager)->put(route('project.update', $project->id), array_merge($projectPayload, [
            'project_name' => 'Proyek CRUD Ubah',
            'status' => 'running',
            'progress' => 45,
        ]))->assertRedirect();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'project_name' => 'Proyek CRUD Ubah', 'progress' => 45]);

        // ---- Project member: create, update, delete ----
        $memberRes = $this->actingAs($manager)->postJson(route('project.members.store', $project->id), [
            'user_id' => $staff->id,
            'role' => 'developer',
        ]);
        $memberRes->assertOk()->assertJsonPath('status', true);
        $member = ProjectMember::where('project_id', $project->id)->where('user_id', $staff->id)->firstOrFail();

        $this->actingAs($manager)->putJson(route('project.members.update', $member->id), ['role' => 'lead'])->assertOk();
        $this->assertSame('lead', $member->fresh()->role);

        $this->actingAs($manager)->deleteJson(route('project.members.destroy', $member->id))->assertOk();
        $this->assertDatabaseMissing('project_members', ['id' => $member->id]);

        // ---- Minutes of Meeting: create, update, delete ----
        $this->actingAs($manager)->post(route('minutes-of-meeting.store'), [
            'project_id' => $project->id,
            'topic' => 'Rapat CRUD',
            'category' => 'notulensi',
            'meeting_date' => now()->format('Y-m-d'),
            'meeting_time' => '09:00',
            'location' => 'Ruang Rapat',
            'discussion_result' => 'Hasil rapat.',
            'participant_ids' => [$staff->id],
        ])->assertRedirect();
        $mom = MinutesOfMeeting::where('topic', 'Rapat CRUD')->firstOrFail();

        $this->actingAs($manager)->put(route('minutes-of-meeting.update', $mom->id), [
            'project_id' => $project->id,
            'topic' => 'Rapat CRUD Ubah',
            'category' => 'berita_acara',
            'meeting_date' => now()->format('Y-m-d'),
            'meeting_time' => '10:00',
            'location' => 'Ruang Taman',
            'discussion_result' => 'Hasil rapat diubah.',
            'participant_ids' => [$staff->id],
        ])->assertRedirect();
        $this->assertDatabaseHas('minutes_of_meetings', ['id' => $mom->id, 'topic' => 'Rapat CRUD Ubah', 'category' => 'berita_acara']);

        // ---- Ticket: create, update, delete ----
        $ticketRes = $this->actingAs($staff)->postJson(route('ticket.store'), [
            'title' => 'Tiket CRUD',
            'description' => 'Deskripsi tiket.',
            'type' => 'issue',
            'priority' => 'high',
            'project_id' => $project->id,
        ]);
        $ticketRes->assertOk()->assertJsonPath('status', true);
        $ticket = Ticket::where('title', 'Tiket CRUD')->firstOrFail();

        $this->actingAs($manager)->putJson(route('ticket.update', $ticket->id), [
            'status' => 'resolved',
            'resolution_note' => 'Sudah selesai.',
        ])->assertOk();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'resolved']);

        // ---- Izin MoM: create, review, delete ----
        $leaveRes = $this->actingAs($staff)->postJson(route('mom-leave.store'), [
            'minutes_of_meeting_id' => $mom->id,
            'reason' => 'Sakit demam.',
        ]);
        $leaveRes->assertOk()->assertJsonPath('status', true);
        $leave = MomLeave::where('user_id', $staff->id)->firstOrFail();

        $this->actingAs($manager)->putJson(route('mom-leave.review', $leave->id), [
            'status' => 'approved',
            'review_note' => 'Disetujui.',
        ])->assertOk()->assertJsonPath('status', true);
        $this->assertSame('approved', $leave->fresh()->status);

        $this->actingAs($manager)->deleteJson(route('mom-leave.destroy', $leave->id))->assertOk();
        $this->assertDatabaseMissing('mom_leaves', ['id' => $leave->id]);

        $this->actingAs($manager)->deleteJson(route('minutes-of-meeting.destroy', $mom->id))->assertOk();
        $this->assertDatabaseMissing('minutes_of_meetings', ['id' => $mom->id]);

        // ---- User: create, update, delete ----
        $userRes = $this->actingAs($manager)->postJson(route('user-management.store'), [
            'name' => 'User CRUD',
            'email' => 'user.crud@example.test',
            'password' => '12341234',
            'role' => 'staff',
            'category' => 'backend',
            'manager_id' => $manager->id,
        ]);
        $userRes->assertOk()->assertJsonPath('status', 'success');
        $createdUser = User::where('email', 'user.crud@example.test')->firstOrFail();

        $this->actingAs($manager)->putJson(route('user-management.update', $createdUser->id), [
            'name' => 'User CRUD Ubah',
            'email' => 'user.crud@example.test',
            'role' => 'staff',
            'category' => 'frontend',
            'manager_id' => $manager->id,
        ])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $createdUser->id, 'name' => 'User CRUD Ubah', 'category' => 'frontend']);

        $this->actingAs($manager)->deleteJson(route('user-management.destroy', $createdUser->id))->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $createdUser->id]);

        // ---- Ticket delete + project delete (last) ----
        $this->actingAs($manager)->deleteJson(route('ticket.destroy', $ticket->id))->assertOk();
        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);

        $this->actingAs($manager)->delete(route('project.destroy', $project->id))->assertRedirect();
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_exports_match_table_columns_as_excel_table(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create(['client_name' => 'PT Kolom Tabel']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'project_name' => 'Proyek Kolom Tabel',
            'created_by' => $manager->id,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'topic' => 'MoM Kolom Tabel',
            'created_by' => $manager->id,
        ]);

        $expectedHeaders = [
            'client.export' => 'No,Kode,Nama Client,Tipe,PIC,Email,Telepon,Alamat,Status',
            'project.export' => 'No,Kode Project,Nama Project,Client,Phase,Status,Prioritas,Progres (%),Tanggal Mulai,Tenggat,PIC Internal,Dibuat Oleh,Deskripsi,PIC Client,Tingkat Risiko,Nomor Kontrak,Tipe Project',
            'user-management.export' => 'No,Nama,Email,Role,Kategori,PIC,Dibuat',
            'minutes-of-meeting.export' => 'No,Project,Kategori,Topik,Tanggal,Waktu,Lokasi,Status,Peserta,Hasil Pembahasan,Catatan,Tugas Developer,Tugas Client',
            'activity-logs.export' => 'No,Waktu (WIB),Pengguna,Role,Aksi,Modul,Objek,Keterangan,IP',
            'manager-report.export' => 'No,Nama Project,Client,Progres (%),Status,Tenggat,PIC',
        ];

        foreach ($expectedHeaders as $route => $expectedHeader) {
            $expectedColumns = explode(',', $expectedHeader);

            // Default export is an Excel file with a styled table.
            $res = $this->actingAs($manager)->get(route($route));
            $res->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', (string) $res->headers->get('content-type'), $route);
            $this->assertStringContainsString('.xlsx', (string) $res->headers->get('content-disposition'), $route);
            $content = $res->streamedContent();
            $this->assertStringStartsWith('PK', $content, $route);

            $entries = $this->xlsxEntries($content);
            $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries, $route);
            $this->assertArrayHasKey('xl/tables/table1.xml', $entries, $route);
            $this->assertStringContainsString('<tableParts count="1">', $entries['xl/worksheets/sheet1.xml'], $route);
            $this->assertStringContainsString('name="NovaData"', $entries['xl/tables/table1.xml'], $route);
            $this->assertStringContainsString('tableStyleInfo', $entries['xl/tables/table1.xml'], $route);
            $this->assertStringContainsString('autoFilter', $entries['xl/tables/table1.xml'], $route);
            $this->assertSame($expectedColumns, $this->xlsxHeaderLabels($entries), $route);

            // CSV download stays available via ?format=csv with the same columns.
            $csvRes = $this->actingAs($manager)->get(route($route, ['format' => 'csv']));
            $csvRes->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'), $route);
            $csvContent = $csvRes->streamedContent();
            $firstLine = trim(preg_replace('/^\xEF\xBB\xBF/', '', strtok($csvContent, "\n")));
            $firstLine = rtrim($firstLine, "\r");
            $this->assertSame($expectedColumns, str_getcsv($firstLine), $route);
        }
    }

    public function test_exported_table_csv_can_be_imported_back(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create([
            'client_code' => 'CL-ROUND-01',
            'client_name' => 'PT Roundtrip',
            'client_type' => 'Swasta',
            'pic_name' => 'Made',
            'email' => 'roundtrip@example.test',
            'phone' => '0361',
            'address' => 'Denpasar',
            'status' => 'active',
        ]);
        $project = Project::factory()->create([
            'project_code' => 'PRJ-ROUND-01',
            'project_name' => 'Proyek Roundtrip',
            'client_id' => $client->id,
            'created_by' => $manager->id,
        ]);
        // Client: delete then import the exported table CSV back.
        $clientCsv = $this->actingAs($manager)->get(route('client.export', ['format' => 'csv']))->streamedContent();
        $client->delete();
        $this->assertDatabaseMissing('clients', ['client_code' => 'CL-ROUND-01']);

        $res = $this->actingAs($manager)->post(route('client.import'), [
            'file' => $this->csv('clients-export.csv', $clientCsv),
        ], ['Accept' => 'application/json']);
        $res->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);
        $this->assertDatabaseHas('clients', ['client_code' => 'CL-ROUND-01', 'client_name' => 'PT Roundtrip']);

        // MoM: create, export, delete, then import the exported table CSV back.
        $reimportedClient = Client::where('client_code', 'CL-ROUND-01')->firstOrFail();
        $project = Project::factory()->create([
            'project_code' => 'PRJ-ROUND-02',
            'project_name' => 'Proyek Roundtrip MoM',
            'client_id' => $reimportedClient->id,
            'created_by' => $manager->id,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'topic' => 'MoM Roundtrip',
            'created_by' => $manager->id,
        ]);
        $momCsv = $this->actingAs($manager)->get(route('minutes-of-meeting.export', ['format' => 'csv']))->streamedContent();
        MinutesOfMeeting::where('topic', 'MoM Roundtrip')->delete();

        $momRes = $this->actingAs($manager)->post(route('minutes-of-meeting.import'), [
            'file' => $this->csv('mom-export.csv', $momCsv),
        ], ['Accept' => 'application/json']);
        $momRes->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);
        $this->assertDatabaseHas('minutes_of_meetings', ['topic' => 'MoM Roundtrip', 'category' => 'notulensi']);
    }

    public function test_izin_mom_lives_on_mom_page_and_not_in_sidebar(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create(['client_name' => 'PT Halaman MoM']);
        Project::factory()->create(['client_id' => $client->id, 'project_name' => 'Proyek Halaman MoM', 'created_by' => $manager->id]);

        $res = $this->actingAs($manager)->get(route('minutes-of-meeting.index'));
        $res->assertOk();
        $html = $res->getContent();

        // Izin MoM button next to Tambah MoM and its own category chip.
        $this->assertStringContainsString('data-mom-open-leave', $html);
        $this->assertStringContainsString('data-mom-category="izin_mom"', $html);
        $this->assertStringContainsString('id="momLeavePanel"', $html);
        $this->assertStringContainsString('id="modalCreateLeave"', $html);

        // Sidebar no longer has its own Izin MoM page link.
        $sidebar = view('components.sidebar', [
            'sidebarActiveUrl' => url('minutes-of-meeting'),
            'sidebarNav' => [
                'dashboard' => ['url' => route('dashboard'), 'active' => false],
                'client' => ['url' => route('client'), 'active' => false],
                'project' => ['url' => route('project.index'), 'active' => false],
                'mom' => ['url' => route('minutes-of-meeting.index'), 'active' => true],
                'ticket' => ['url' => route('ticket.index'), 'active' => false],
                'manager_report' => ['url' => route('manager-report'), 'active' => false],
                'user_management' => ['url' => route('user-management'), 'active' => false],
                'access_control' => ['url' => route('access-control.index'), 'active' => false],
                'chatbot' => ['url' => route('chatbot.index'), 'active' => false],
                'activity_log' => ['url' => route('activity-logs.index'), 'active' => false],
                'profile' => ['url' => route('profile.index'), 'active' => false],
            ],
            'shellUser' => $manager,
            'shellUserPhoto' => asset('media/avatar.png'),
            'shellUserPhotoStyle' => '',
        ])->render();
        $this->assertStringNotContainsString('mom-leave', $sidebar);
        $this->assertStringContainsString('nav.mom_leave', $html);
    }

    public function test_splash_screen_has_no_balinese_ornaments(): void
    {
        $user = User::factory()->create(['role' => 'manager']);

        $res = $this->actingAs($user)
            ->withSession(['nova_show_login_splash' => true])
            ->get(route('dashboard'));
        $res->assertOk();
        $html = $res->getContent();

        $this->assertStringContainsString('id="novaLoginSplash"', $html);
        $this->assertStringContainsString('nova-splash__logo', $html);
        $this->assertStringNotContainsString('nova-splash__ornaments', $html);
        $this->assertStringNotContainsString('nova-splash__orn--barong', $html);
        $this->assertStringNotContainsString('nova-splash__orn--poleng', $html);
        $this->assertStringNotContainsString('/media/batik/', $html);
    }
}
