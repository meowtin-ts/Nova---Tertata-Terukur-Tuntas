<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_export_endpoints_return_csv_with_data(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create(['client_name' => 'PT Ekspor Uji']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'project_name' => 'Proyek Ekspor',
            'created_by' => $manager->id,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'topic' => 'Rapat Ekspor',
            'created_by' => $manager->id,
        ]);

        $projectExport = $this->actingAs($manager)->get(route('project.export'));
        $projectExport->assertOk();
        $this->assertStringContainsString('Proyek Ekspor', $projectExport->streamedContent());

        $clientExport = $this->actingAs($manager)->get(route('client.export'));
        $clientExport->assertOk();
        $this->assertStringContainsString('PT Ekspor Uji', $clientExport->streamedContent());

        $userExport = $this->actingAs($manager)->get(route('user-management.export'));
        $userExport->assertOk();
        $this->assertStringContainsString($manager->email, $userExport->streamedContent());
        $this->assertStringNotContainsString('password', strtolower($userExport->streamedContent()));

        $momExport = $this->actingAs($manager)->get(route('minutes-of-meeting.export'));
        $momExport->assertOk();
        $this->assertStringContainsString('Rapat Ekspor', $momExport->streamedContent());

        $logExport = $this->actingAs($manager)->get(route('activity-logs.export'));
        $logExport->assertOk();
    }

    public function test_client_import_from_csv_creates_clients_and_skips_duplicates(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $csv = "client_code,client_name,client_type,pic_name,email,phone,address,status\n"
            . "CL-901,PT Import Baru,Swasta,Budi,budi@example.test,08123,Jalan Uji,active\n"
            . ",PT Import Kedua,Pemerintah,Siti,siti@example.test,08999,Jalan Dua,inactive\n";

        $res = $this->actingAs($manager)->post(route('client.import'), [
            'file' => $this->csv('clients.csv', $csv),
        ], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('created', 2)
            ->assertJsonPath('skipped', 0);

        $this->assertDatabaseHas('clients', [
            'client_code' => 'CL-901',
            'client_name' => 'PT Import Baru',
        ]);

        // Same code again is skipped with a clear error message.
        $dup = $this->actingAs($manager)->post(route('client.import'), [
            'file' => $this->csv('clients.csv', $csv),
        ], ['Accept' => 'application/json']);

        $dup->assertOk()->assertJsonPath('skipped', 1);
        $this->assertNotEmpty($dup->json('errors'));
    }

    public function test_user_import_creates_user_with_default_password(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $csv = "name,email,role,category,manager_email,password\n"
            . "User Import,user.import@example.test,staff,backend,{$manager->email},\n";

        $res = $this->actingAs($manager)->post(route('user-management.import'), [
            'file' => $this->csv('users.csv', $csv),
        ], ['Accept' => 'application/json']);

        $res->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);

        $user = User::where('email', 'user.import@example.test')->firstOrFail();
        $this->assertSame('staff', $user->role);
        $this->assertSame('backend', $user->category);
        $this->assertSame($manager->id, $user->manager_id);
        $this->assertTrue(Hash::check('12341234', $user->getRawOriginal('password')));
    }

    public function test_project_and_mom_import_from_csv(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        Client::factory()->create(['client_name' => 'PT Client Impor']);

        $projectCsv = "project_name,client_name,status,phase,priority,progress,start_date,end_date\n"
            . "Proyek Import,PT Client Impor,running,pelaksanaan,high,40,2026-01-01,2026-06-30\n";

        $projectRes = $this->actingAs($manager)->post(route('project.import'), [
            'file' => $this->csv('projects.csv', $projectCsv),
        ], ['Accept' => 'application/json']);

        $projectRes->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);

        $project = Project::where('project_name', 'Proyek Import')->firstOrFail();
        $this->assertSame('running', $project->status);
        $this->assertSame(40, $project->progress);

        $momCsv = "project_name,topic,category,meeting_date,meeting_time,location\n"
            . "Proyek Import,Rapat Import,berita_acara,2026-02-10,09:30,Ruang Rapat\n";

        $momRes = $this->actingAs($manager)->post(route('minutes-of-meeting.import'), [
            'file' => $this->csv('mom.csv', $momCsv),
        ], ['Accept' => 'application/json']);

        $momRes->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);

        $this->assertDatabaseHas('minutes_of_meetings', [
            'project_id' => $project->id,
            'topic' => 'Rapat Import',
            'category' => 'berita_acara',
            'location' => 'Ruang Rapat',
        ]);
    }

    public function test_import_templates_match_import_columns(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $templates = [
            'user-management.export' => 'name,email,role,category,pic_user,manager_email,password',
            'client.export' => 'client_code,client_name,client_type,pic_name,email,phone,address,status',
            'project.export' => 'project_name,client_name,status,phase,priority,progress,start_date,end_date,pic_internal',
            'minutes-of-meeting.export' => 'project_name,topic,category,meeting_date,meeting_time,location,discussion_result,note',
        ];

        foreach ($templates as $route => $expectedHeader) {
            $res = $this->actingAs($manager)->get(route($route, ['template' => 1]));
            $res->assertOk();
            $firstLine = trim(preg_replace('/^\xEF\xBB\xBF/', '', $res->streamedContent()));
            $this->assertSame($expectedHeader, $firstLine, $route);
        }
    }

    public function test_project_import_accepts_exported_indonesian_headers(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        Client::factory()->create(['client_name' => 'PT Header Ekspor']);

        $csv = "No,Kode Project,Nama Project,Client,Phase,Status,Prioritas,Progres (%),Tanggal Mulai,Tenggat,PIC Internal,Dibuat Oleh\n"
            . "1,PRJ-2026-777,Proyek Header,PT Header Ekspor,pelaksanaan,running,high,55,2026-03-01,2026-09-30,Budi,Manager\n";

        $res = $this->actingAs($manager)->post(route('project.import'), [
            'file' => $this->csv('projects.csv', $csv),
        ], ['Accept' => 'application/json']);

        $res->assertOk()->assertJsonPath('status', true)->assertJsonPath('created', 1);

        $project = Project::where('project_code', 'PRJ-2026-777')->firstOrFail();
        $this->assertSame('high', $project->priority);
        $this->assertSame(55, $project->progress);
        $this->assertSame('2026-03-01', $project->start_date->format('Y-m-d'));
        $this->assertSame('2026-09-30', $project->end_date->format('Y-m-d'));
        $this->assertSame('Budi', $project->pic_internal);
    }

    public function test_manager_report_export_returns_csv_table(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create(['client_name' => 'PT Ekspor Tabel']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'project_name' => 'Proyek Tabel Laporan',
            'created_by' => $manager->id,
            'progress' => 65,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'topic' => 'Rapat Tabel',
            'created_by' => $manager->id,
        ]);

        $res = $this->actingAs($manager)->get(route('manager-report.export'));

        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $res->headers->get('content-disposition'));
        $content = $res->streamedContent();
        $this->assertStringNotContainsString('%PDF', $content);
        $lines = preg_split('/\r\n|\n/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $content)));
        $this->assertSame(['No', 'Nama Project', 'Client', 'Progres (%)', 'Status', 'Tenggat', 'PIC'], str_getcsv($lines[0]));
        $this->assertStringContainsString('Proyek Tabel Laporan', $content);
    }

    public function test_staff_without_manage_permission_cannot_import(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->post(route('client.import'), [
            'file' => $this->csv('clients.csv', "client_name\nPT Ditolak\n"),
        ], ['Accept' => 'application/json'])->assertForbidden();

        $this->actingAs($staff)->post(route('project.import'), [
            'file' => $this->csv('projects.csv', "project_name\nProyek Ditolak\n"),
        ], ['Accept' => 'application/json'])->assertForbidden();
    }
}
