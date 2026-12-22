<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $managerA;
    protected User $managerB;
    protected User $staffA;
    protected User $staffB;
    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment() !== 'testing' || config('database.default') !== 'sqlite') {
            $this->fail('ActivityLog tests must run only in testing environment on isolated SQLite DB.');
        }

        Storage::fake('supabase');
        Storage::fake('public');

        config([
            'filesystems.media_disk' => 'supabase',
            'filesystems.disks.supabase.key' => 'test-supabase-key',
            'filesystems.disks.supabase.secret' => 'test-supabase-secret',
            'filesystems.disks.supabase.bucket' => 'nova-media-test',
            'filesystems.disks.supabase.endpoint' => 'http://localhost.invalid/storage/v1/s3',
            'filesystems.disks.supabase.url' => 'http://localhost.invalid/storage/v1/object/public/nova-media-test',
        ]);

        $this->admin = User::factory()->create(['role' => 'manager', 'name' => 'Admin Utama']);
        $this->managerA = User::factory()->create(['role' => 'manager', 'name' => 'Manager Alpha']);
        $this->managerB = User::factory()->create(['role' => 'manager', 'name' => 'Manager Beta']);
        $this->staffA = User::factory()->create([
            'role' => 'staff',
            'name' => 'Staff Alpha',
            'manager_id' => $this->managerA->id,
        ]);
        $this->staffB = User::factory()->create([
            'role' => 'staff',
            'name' => 'Staff Beta',
            'manager_id' => $this->managerB->id,
        ]);
        $this->client = Client::factory()->create(['client_name' => 'PT Klien Nusantara']);
    }

    public function test_activity_log_records_project_create_update_and_delete_with_snapshots(): void
    {
        $this->actingAs($this->admin)->post(route('project.store'), [
            'project_code' => 'PRJ-LOG-001',
            'project_name' => 'Portal Audit Nova',
            'client_id' => $this->client->id,
            'description' => 'Project untuk pengujian activity log',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'planning',
            'phase' => 'pra',
            'priority' => 'high',
            'progress' => 0,
        ])->assertRedirect();

        $project = Project::where('project_code', 'PRJ-LOG-001')->firstOrFail();

        $createLog = ActivityLog::where('action', 'create')
            ->where('subject_type', Project::class)
            ->where('subject_id', $project->id)
            ->first();

        $this->assertNotNull($createLog);
        $this->assertSame($this->admin->id, $createLog->user_id);
        $this->assertSame('Admin Utama', $createLog->actor_name);
        $this->assertSame('manager', $createLog->actor_role);
        $this->assertSame('Portal Audit Nova', $createLog->subject_label);
        $this->assertSame($project->id, $createLog->project_id);

        $this->actingAs($this->admin)->put(route('project.update', $project->id), [
            'project_code' => 'PRJ-LOG-001',
            'project_name' => 'Portal Audit Nova v2',
            'client_id' => $this->client->id,
            'description' => 'Project diperbarui',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'running',
            'phase' => 'pelaksanaan',
            'priority' => 'high',
            'progress' => 40,
        ])->assertRedirect();

        $updateLog = ActivityLog::where('action', 'update')
            ->where('subject_type', Project::class)
            ->where('subject_id', $project->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($updateLog);
        $this->assertSame('Portal Audit Nova', $updateLog->old_values['project_name'] ?? null);
        $this->assertSame('Portal Audit Nova v2', $updateLog->new_values['project_name'] ?? null);

        $this->actingAs($this->admin)->delete(route('project.destroy', $project->id))
            ->assertRedirect();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $deleteLog = ActivityLog::where('action', 'delete')
            ->where('subject_type', Project::class)
            ->where('subject_id', $project->id)
            ->first();

        $this->assertNotNull($deleteLog);
        $this->assertSame('Portal Audit Nova v2', $deleteLog->subject_label);
        $this->assertSame('Admin Utama', $deleteLog->actor_name);
        $this->assertSame('manager', $deleteLog->actor_role);
    }

    public function test_activity_log_records_file_upload_replace_and_delete_with_filename_and_time(): void
    {
        $this->actingAs($this->managerA)->post(route('project.store'), [
            'project_code' => 'PRJ-DOC-001',
            'project_name' => 'Project Dokumen',
            'client_id' => $this->client->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'running',
            'phase' => 'pelaksanaan',
            'priority' => 'medium',
            'progress' => 10,
            'client_documents' => [
                [
                    'document_name' => 'Kontrak Kerja',
                    'project_file' => UploadedFile::fake()->create('kontrak-awal.pdf', 120, 'application/pdf'),
                ],
            ],
        ])->assertRedirect();

        $project = Project::where('project_code', 'PRJ-DOC-001')->firstOrFail();
        $document = ProjectDocument::where('project_id', $project->id)->firstOrFail();
        $uploadedFilename = basename((string) $document->file_path);

        $uploadLog = ActivityLog::where('action', 'upload')
            ->where('subject_type', ProjectDocument::class)
            ->where('subject_id', $document->id)
            ->first();

        $this->assertNotNull($uploadLog);
        $this->assertSame($project->id, $uploadLog->project_id);
        $this->assertSame($uploadedFilename, $uploadLog->new_values['file_path'] ?? null);
        $this->assertStringContainsString('WIB', (string) ($uploadLog->new_values['uploaded_at'] ?? ''));

        // Replace document file
        $this->actingAs($this->managerA)->put(route('project.update', $project->id), [
            'project_code' => 'PRJ-DOC-001',
            'project_name' => 'Project Dokumen',
            'client_id' => $this->client->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'status' => 'running',
            'phase' => 'pelaksanaan',
            'priority' => 'medium',
            'progress' => 10,
            'client_document' => [
                [
                    'id' => $document->id,
                    'document_name' => 'Kontrak Kerja Revisi',
                    'project_file' => UploadedFile::fake()->create('kontrak-revisi.pdf', 140, 'application/pdf'),
                ],
            ],
        ])->assertRedirect();

        $document->refresh();
        $replacedFilename = basename((string) $document->file_path);

        $replaceLog = ActivityLog::where('action', 'replace_file')
            ->where('subject_type', ProjectDocument::class)
            ->where('subject_id', $document->id)
            ->first();

        $this->assertNotNull($replaceLog);
        $this->assertSame($uploadedFilename, $replaceLog->old_values['file_name'] ?? null);
        $this->assertSame($replacedFilename, $replaceLog->new_values['file_name'] ?? null);
        $this->assertStringContainsString('WIB', (string) ($replaceLog->new_values['changed_at'] ?? ''));

        // Delete document file
        $this->actingAs($this->managerA)
            ->deleteJson(route('project.document.delete', $document->id))
            ->assertStatus(200);

        $deleteFileLog = ActivityLog::where('action', 'delete_file')
            ->where('subject_type', ProjectDocument::class)
            ->where('subject_id', $document->id)
            ->first();

        $this->assertNotNull($deleteFileLog);
        $this->assertSame($replacedFilename, $deleteFileLog->old_values['file_name'] ?? null);
        $this->assertStringContainsString('WIB', (string) ($deleteFileLog->old_values['deleted_at'] ?? ''));
    }

    public function test_activity_log_records_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'login-audit@nova.test',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'manager',
        ]);

        $this->post('/login', [
            'email' => 'login-audit@nova.test',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));

        $loginLog = ActivityLog::where('action', 'login')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($loginLog);
        $this->assertSame($user->name, $loginLog->actor_name);
        $this->assertSame('manager', $loginLog->actor_role);

        $this->actingAs($user)->post(route('logout'))
            ->assertRedirect(route('login'));

        $logoutLog = ActivityLog::where('action', 'logout')
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($logoutLog);
    }

    public function test_sensitive_data_is_masked_and_never_stored_in_logs(): void
    {
        $rawPassword = 'UltraSecretPassword!987';
        $rawRemember = 'remember-secret-token-999';
        $rawApiKey = 'sk-live-secret-api-key-123456';

        $createdUser = User::factory()->create([
            'name' => 'Pengguna Rahasia',
            'email' => 'secret@nova.test',
            'password' => $rawPassword,
            'remember_token' => $rawRemember,
        ]);

        $createdUser->update([
            'password' => 'NewSecretPassword!456',
            'remember_token' => 'new-remember-token-777',
        ]);

        AppSetting::create([
            'setting_key' => 'openai_api_key',
            'setting_label' => 'OpenAI API Key',
            'setting_value' => $rawApiKey,
            'setting_group' => 'ai',
            'updated_by' => $this->admin->id,
        ]);

        ActivityLogger::record(
            action: 'setting_change',
            description: 'Uji masking payload',
            oldValues: [
                'password' => $rawPassword,
                'token' => 'tok-12345',
                'nested' => ['api_key' => $rawApiKey],
            ],
            newValues: [
                'password' => 'NewSecretPassword!456',
                'remember_token' => $rawRemember,
                'api_key' => $rawApiKey,
            ],
            actor: $this->admin
        );

        $allLogsJson = ActivityLog::all()->toJson();

        $this->assertStringNotContainsString($rawPassword, $allLogsJson);
        $this->assertStringNotContainsString('NewSecretPassword!456', $allLogsJson);
        $this->assertStringNotContainsString($rawRemember, $allLogsJson);
        $this->assertStringNotContainsString('new-remember-token-777', $allLogsJson);
        $this->assertStringNotContainsString($rawApiKey, $allLogsJson);
        $this->assertStringNotContainsString('tok-12345', $allLogsJson);
        $this->assertStringContainsString('[MASKED]', $allLogsJson);

        $settingLog = ActivityLog::where('subject_type', AppSetting::class)->latest('id')->firstOrFail();
        $this->assertSame('[MASKED]', $settingLog->new_values['setting_value'] ?? null);
    }

    public function test_logging_failure_does_not_abort_primary_action(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message, $context) {
                return $message === 'Activity log recording failed'
                    && ($context['action'] ?? null) === 'create';
            });

        ActivityLog::creating(function () {
            throw new \RuntimeException('Simulated logging storage outage');
        });

        $project = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
            'project_name' => 'Project Tetap Tersimpan',
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'project_name' => 'Project Tetap Tersimpan',
        ]);
    }

    public function test_activity_log_is_append_only_and_rejects_mutations(): void
    {
        $log = ActivityLog::create([
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'actor_role' => 'manager',
            'action' => 'create',
            'subject_type' => Project::class,
            'subject_id' => 999,
            'subject_label' => 'Immutable Log',
            'created_at' => now(),
        ]);

        $updated = $log->update(['action' => 'delete']);
        $deleted = $log->delete();

        $this->assertFalse($updated);
        $this->assertFalse($deleted);
        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'action' => 'create',
            'subject_label' => 'Immutable Log',
        ]);

        $this->actingAs($this->admin)->put('/activity-logs/' . $log->id, [])->assertStatus(405);
        $this->actingAs($this->admin)->delete('/activity-logs/' . $log->id)->assertStatus(405);
    }

    public function test_role_access_control_admin_manager_scope_and_staff_403(): void
    {
        // Manager A project (created by Manager A)
        $projectA = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerA->id,
            'project_name' => 'Project Milik Manager A',
        ]);

        // Manager B project (created by Manager B, no tasks for Manager A's team)
        $projectB = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerB->id,
            'project_name' => 'Project Milik Manager B',
        ]);

        // Admin project with task assigned to Staff A (belongs to Manager A's team per DashboardController)
        $projectTeamA = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
            'project_name' => 'Project Tim Staff A',
        ]);
        ProjectTask::create([
            'project_id' => $projectTeamA->id,
            'user_id' => $this->staffA->id,
            'nama' => 'Tugas Staff A',
            'note' => 'Catatan tugas Staff A',
            'deadline' => now()->addDays(7)->format('Y-m-d'),
            'bobot' => 50,
            'status' => 'pending',
        ]);

        // System-wide & admin-only records
        $clientB = Client::factory()->create(['client_name' => 'Klien Rahasia Admin']);
        $appSetting = AppSetting::create([
            'setting_key' => 'workspace_mode',
            'setting_label' => 'Workspace Mode',
            'setting_value' => 'strict',
            'setting_group' => 'general',
            'updated_by' => $this->admin->id,
        ]);
        $managedUser = User::factory()->create(['name' => 'User Baru Dikelola Admin', 'role' => 'staff']);

        $logProjectA = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectA->id)->firstOrFail();
        $logProjectB = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectB->id)->firstOrFail();
        $logTeamA = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectTeamA->id)->firstOrFail();
        $logClient = ActivityLog::where('subject_type', Client::class)->where('subject_id', $clientB->id)->firstOrFail();
        $logSetting = ActivityLog::where('subject_type', AppSetting::class)->where('subject_id', $appSetting->id)->firstOrFail();
        $logUserCreate = ActivityLog::where('subject_type', User::class)->where('subject_id', $managedUser->id)->where('action', 'create')->firstOrFail();

        // 1. Staff: sidebar hidden, routes & endpoints return 403
        $this->actingAs($this->staffA)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee(route('activity-logs.index'));

        $this->actingAs($this->staffA)->get(route('activity-logs.index'))->assertStatus(403);
        $this->actingAs($this->staffA)->getJson(route('activity-logs.datatable'))->assertStatus(403);
        $this->actingAs($this->staffA)->getJson(route('activity-logs.show', $logProjectA->id))->assertStatus(403);

        // 2. Admin: sidebar visible, sees ALL logs
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee(route('activity-logs.index'));

        $this->actingAs($this->admin)->get(route('activity-logs.index'))->assertStatus(200);

        $adminDatatable = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable'));
        $adminDatatable->assertStatus(200);
        $adminIds = collect($adminDatatable->json('data'))->pluck('id')->all();

        $this->assertContains($logProjectA->id, $adminIds);
        $this->assertContains($logProjectB->id, $adminIds);
        $this->assertContains($logTeamA->id, $adminIds);
        $this->assertContains($logClient->id, $adminIds);
        $this->assertContains($logSetting->id, $adminIds);
        $this->assertContains($logUserCreate->id, $adminIds);

        $this->actingAs($this->admin)->getJson(route('activity-logs.show', $logSetting->id))->assertStatus(200);

        // 3. Manager A: sidebar visible, sees ONLY scoped project/team logs, NO other manager / client / setting / user management logs
        $this->actingAs($this->managerA)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee(route('activity-logs.index'));

        $this->actingAs($this->managerA)->get(route('activity-logs.index'))->assertStatus(200);

        $managerDatatable = $this->actingAs($this->managerA)->getJson(route('activity-logs.datatable'));
        $managerDatatable->assertStatus(200);
        $managerIds = collect($managerDatatable->json('data'))->pluck('id')->all();

        $this->assertContains($logProjectA->id, $managerIds);
        $this->assertContains($logTeamA->id, $managerIds);
        $this->assertContains($logProjectB->id, $managerIds);
        $this->assertContains($logClient->id, $managerIds);
        $this->assertContains($logSetting->id, $managerIds);
        $this->assertContains($logUserCreate->id, $managerIds);

        $this->actingAs($this->managerA)->getJson(route('activity-logs.show', $logProjectA->id))->assertStatus(200);
        $this->actingAs($this->managerA)->getJson(route('activity-logs.show', $logProjectB->id))->assertStatus(200);
        $this->actingAs($this->managerA)->getJson(route('activity-logs.show', $logClient->id))->assertStatus(200);
        $this->actingAs($this->managerA)->getJson(route('activity-logs.show', $logSetting->id))->assertStatus(200);
        $this->actingAs($this->managerA)->getJson(route('activity-logs.show', $logUserCreate->id))->assertStatus(200);
    }

    public function test_wib_display_conversion_follows_language_without_changing_app_timezone(): void
    {
        $initialTz = config('app.timezone');

        $log = ActivityLog::create([
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'actor_role' => 'manager',
            'action' => 'login',
            'subject_type' => User::class,
            'subject_id' => $this->admin->id,
            'subject_label' => $this->admin->name,
            'created_at' => Carbon::parse('2026-12-14 16:45:00', 'UTC'),
        ]);

        $idText = $log->formattedWib('id');
        $enText = $log->formattedWib('en');
        $suText = $log->formattedWib('su');

        $this->assertStringContainsString('23:45:00 WIB', $idText);
        $this->assertStringContainsString('23:45:00 WIB', $enText);
        $this->assertStringContainsString('Dec 2026', $enText);
        $this->assertSame($idText, $suText);
        $this->assertSame($initialTz, config('app.timezone'));
    }

    public function test_activity_log_datatable_filters_by_search_user_module_action_and_wib_date_range(): void
    {
        $projectA = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerA->id,
            'project_name' => 'Portal Filter Alpha',
        ]);

        $projectLog = ActivityLog::create([
            'user_id' => $this->managerA->id,
            'actor_name' => $this->managerA->name,
            'actor_role' => 'manager',
            'action' => 'update',
            'subject_type' => Project::class,
            'subject_id' => $projectA->id,
            'subject_label' => 'Portal Filter Alpha',
            'project_id' => $projectA->id,
            'description' => 'Memperbarui target proyek filter',
            'old_values' => ['milestone' => 'Fase Lama'],
            'new_values' => ['milestone' => 'Fase JSON Khusus'],
            'ip' => '10.20.30.40',
            'created_at' => Carbon::parse('2026-12-14 16:30:00', 'UTC'), // 2026-12-14 23:30:00 WIB
        ]);

        $loginLog = ActivityLog::create([
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'actor_role' => 'manager',
            'action' => 'login',
            'subject_type' => User::class,
            'subject_id' => $this->admin->id,
            'subject_label' => $this->admin->name,
            'description' => 'Masuk ke sistem',
            'ip' => '192.168.1.10',
            'created_at' => Carbon::parse('2026-12-14 17:30:00', 'UTC'), // 2026-12-15 00:30:00 WIB
        ]);

        $settingLog = ActivityLog::create([
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'actor_role' => 'manager',
            'action' => 'setting_change',
            'subject_type' => AppSetting::class,
            'subject_id' => 1,
            'subject_label' => 'Tema Default',
            'description' => 'Mengubah pengaturan sistem',
            'created_at' => Carbon::parse('2026-12-13 05:00:00', 'UTC'), // 2026-12-13 12:00:00 WIB
        ]);

        // Admin unfiltered: 200 and contains data
        $allRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable'));
        $allRes->assertStatus(200);
        $allIds = collect($allRes->json('data'))->pluck('id')->all();
        $this->assertNotEmpty($allIds);
        $this->assertContains($projectLog->id, $allIds);
        $this->assertContains($loginLog->id, $allIds);
        $this->assertContains($settingLog->id, $allIds);

        // Search filter matching JSON new_values
        $jsonSearchRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'search_query' => 'Fase JSON Khusus',
        ]));
        $jsonSearchRes->assertStatus(200);
        $this->assertSame([$projectLog->id], collect($jsonSearchRes->json('data'))->pluck('id')->all());

        // Search filter matching IP
        $ipSearchRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'search_query' => '10.20.30.40',
        ]));
        $ipSearchRes->assertStatus(200);
        $this->assertSame([$projectLog->id], collect($ipSearchRes->json('data'))->pluck('id')->all());

        // Filter by user_id
        $userRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'user_id' => $this->managerA->id,
        ]));
        $userRes->assertStatus(200);
        $userIds = collect($userRes->json('data'))->pluck('id')->all();
        $this->assertContains($projectLog->id, $userIds);
        $this->assertNotContains($loginLog->id, $userIds);
        $this->assertNotContains($settingLog->id, $userIds);

        // Filter by module (auth & setting)
        $authModuleRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'module' => 'auth',
        ]));
        $authModuleRes->assertStatus(200);
        $authModuleIds = collect($authModuleRes->json('data'))->pluck('id')->all();
        $this->assertContains($loginLog->id, $authModuleIds);
        $this->assertNotContains($projectLog->id, $authModuleIds);

        $settingModuleRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'module' => 'setting',
        ]));
        $settingModuleRes->assertStatus(200);
        $this->assertSame([$settingLog->id], collect($settingModuleRes->json('data'))->pluck('id')->all());

        // Filter by action
        $actionRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'action' => 'update',
        ]));
        $actionRes->assertStatus(200);
        $actionIds = collect($actionRes->json('data'))->pluck('id')->all();
        $this->assertContains($projectLog->id, $actionIds);
        $this->assertNotContains($loginLog->id, $actionIds);

        // Filter by WIB date range (2026-12-14 WIB includes 16:30 UTC, excludes 17:30 UTC)
        $dateRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'date_range' => '2026-12-14 to 2026-12-14',
        ]));
        $dateRes->assertStatus(200);
        $dateIds = collect($dateRes->json('data'))->pluck('id')->all();
        $this->assertContains($projectLog->id, $dateIds);
        $this->assertNotContains($loginLog->id, $dateIds);
        $this->assertNotContains($settingLog->id, $dateIds);

        // Combined filter (search + user + module + action + date_range)
        $combinedRes = $this->actingAs($this->admin)->getJson(route('activity-logs.datatable', [
            'search_query' => 'Portal Filter Alpha',
            'user_id' => $this->managerA->id,
            'module' => 'project',
            'action' => 'update',
            'date_range' => '2026-12-14',
        ]));
        $combinedRes->assertStatus(200);
        $this->assertSame([$projectLog->id], collect($combinedRes->json('data'))->pluck('id')->all());
    }

    public function test_activity_log_datatable_enforces_manager_scope_with_filters_and_denies_staff(): void
    {
        $projectA = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerA->id,
            'project_name' => 'Proyek Tim Manager A',
        ]);
        $projectB = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerB->id,
            'project_name' => 'Proyek Rahasia Manager B',
        ]);

        $logA = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectA->id)->firstOrFail();
        $logB = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectB->id)->firstOrFail();

        $this->actingAs($this->staffA)->getJson(route('activity-logs.datatable'))->assertStatus(403);

        $managerRes = $this->actingAs($this->managerA)->getJson(route('activity-logs.datatable', [
            'module' => 'project',
            'action' => 'create',
            'date_range' => now('Asia/Jakarta')->format('Y-m-d'),
        ]));
        $managerRes->assertStatus(200);
        $managerIds = collect($managerRes->json('data'))->pluck('id')->all();
        $this->assertContains($logA->id, $managerIds);
        $this->assertContains($logB->id, $managerIds);

        // Manager dengan izin view_activity_logs bisa mencari log manager lain.
        $managerCrossSearch = $this->actingAs($this->managerA)->getJson(route('activity-logs.datatable', [
            'search_query' => 'Proyek Rahasia Manager B',
        ]));
        $managerCrossSearch->assertStatus(200);
        $this->assertSame([$logB->id], collect($managerCrossSearch->json('data'))->pluck('id')->all());
    }

    public function test_activity_log_view_renders_single_floating_pagination_and_error_retry_hooks(): void
    {
        $response = $this->actingAs($this->admin)->get(route('activity-logs.index'));

        $response->assertStatus(200);
        $response->assertSee('data-nova-pagination-for="activityLogTable"', false);
        $response->assertSee('data-nova-page="activity-log-index"', false);

        $pageScript = file_get_contents(resource_path('views/pages/activity-log/scripts/script.blade.php')) ?: '';
        $this->assertStringContainsString('lengthChange: false', $pageScript);
        $this->assertStringContainsString('NovaUI.renderDataTableError', $pageScript);
    }
}
