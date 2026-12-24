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

    public function test_export_endpoints_return_excel_table_with_data(): void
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
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $projectExport->headers->get('content-type'));
        $entries = $this->xlsxEntries($projectExport->streamedContent());
        $this->assertStringContainsString('Proyek Ekspor', $entries['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('NovaData', $entries['xl/tables/table1.xml']);

        $clientExport = $this->actingAs($manager)->get(route('client.export'));
        $clientExport->assertOk();
        $entries = $this->xlsxEntries($clientExport->streamedContent());
        $this->assertStringContainsString('PT Ekspor Uji', $entries['xl/worksheets/sheet1.xml']);

        $userExport = $this->actingAs($manager)->get(route('user-management.export'));
        $userExport->assertOk();
        $entries = $this->xlsxEntries($userExport->streamedContent());
        $this->assertStringContainsString($manager->email, $entries['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('password', strtolower($entries['xl/worksheets/sheet1.xml']));

        $momExport = $this->actingAs($manager)->get(route('minutes-of-meeting.export'));
        $momExport->assertOk();
        $entries = $this->xlsxEntries($momExport->streamedContent());
        $this->assertStringContainsString('Rapat Ekspor', $entries['xl/worksheets/sheet1.xml']);

        $logExport = $this->actingAs($manager)->get(route('activity-logs.export'));
        $logExport->assertOk();
        $entries = $this->xlsxEntries($logExport->streamedContent());
        $this->assertArrayHasKey('xl/tables/table1.xml', $entries);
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

    public function test_manager_report_export_returns_excel_table(): void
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
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $res->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $res->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $res->headers->get('content-disposition'));
        $content = $res->streamedContent();
        $this->assertStringStartsWith('PK', $content);
        $entries = $this->xlsxEntries($content);
        $this->assertSame(
            ['No', 'Nama Project', 'Client', 'Progres (%)', 'Status', 'Tenggat', 'PIC'],
            $this->xlsxHeaderLabels($entries)
        );
        $this->assertStringContainsString('Proyek Tabel Laporan', $entries['xl/worksheets/sheet1.xml']);
        $this->assertArrayHasKey('xl/tables/table1.xml', $entries);
        $this->assertStringContainsString('autoFilter', $entries['xl/tables/table1.xml']);
        // The report also includes the MoM follow-up content on its own sheet.
        $this->assertArrayHasKey('xl/worksheets/sheet2.xml', $entries);
        $this->assertStringContainsString('Rapat Tabel', $entries['xl/worksheets/sheet2.xml']);
        $this->assertStringContainsString('Tindak Lanjut MoM', $entries['xl/workbook.xml']);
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
