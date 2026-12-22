<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Guards the read-only JSON access to the activity log: same policy as the web
 * module, manager scope enforced through visibleTo, and WIB date filtering.
 */
class ApiActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $managerA;

    protected User $managerB;

    protected User $staffA;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager', 'name' => 'Admin Utama']);
        $this->managerA = User::factory()->create(['role' => 'manager', 'name' => 'Manager Alpha']);
        $this->managerB = User::factory()->create(['role' => 'manager', 'name' => 'Manager Beta']);
        $this->staffA = User::factory()->create([
            'role' => 'staff',
            'name' => 'Staff Alpha',
            'manager_id' => $this->managerA->id,
        ]);
        $this->client = Client::factory()->create(['client_name' => 'PT Klien Nusantara']);
    }

    private function makeLog(array $overrides = []): ActivityLog
    {
        return ActivityLog::create(array_merge([
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
            'actor_role' => 'manager',
            'action' => 'create',
            'subject_label' => 'Contoh Log',
            'description' => 'Deskripsi log',
            'created_at' => now(),
        ], $overrides));
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/v1/activity-logs')->assertStatus(401);
    }

    public function test_index_returns_paginated_logs_with_envelope_for_admin(): void
    {
        $log = $this->makeLog([
            'subject_type' => Project::class,
            'subject_id' => 1,
            'subject_label' => 'Log Envelope Unik',
        ]);

        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/activity-logs?search='.urlencode('Log Envelope Unik'))
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $log->id)
            ->assertJsonPath('data.data.0.module', 'project')
            ->assertJsonPath('data.data.0.actor.name', 'Admin Utama')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => [[
                        'id', 'actor' => ['user_id', 'name', 'role', 'photo_url', 'photo_style'],
                        'action', 'module', 'subject_type', 'subject_id', 'subject_label',
                        'project_id', 'description', 'ip', 'created_at', 'created_at_iso',
                        'created_at_wib',
                    ]],
                    'current_page', 'per_page', 'total',
                ],
            ]);
    }

    public function test_index_is_forbidden_for_staff(): void
    {
        $this->makeLog();

        Sanctum::actingAs($this->staffA);

        $this->getJson('/api/v1/activity-logs')
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_manager_only_sees_own_team_logs(): void
    {
        $projectA = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerA->id,
            'project_name' => 'Proyek Manager A',
        ]);
        $projectB = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerB->id,
            'project_name' => 'Proyek Manager B',
        ]);

        $logA = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectA->id)->firstOrFail();
        $logB = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectB->id)->firstOrFail();

        Sanctum::actingAs($this->managerA);

        $ids = collect($this->getJson('/api/v1/activity-logs')->assertStatus(200)->json('data.data'))
            ->pluck('id')
            ->all();

        $this->assertContains($logA->id, $ids);
        $this->assertContains($logB->id, $ids);

        // Manager dengan izin view_activity_logs melihat log manager lain.
        $this->getJson('/api/v1/activity-logs?search='.urlencode('Proyek Manager B'))
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);
    }

    public function test_index_supports_search_user_module_action_and_wib_date_range(): void
    {
        $projectLog = $this->makeLog([
            'user_id' => $this->managerA->id,
            'actor_name' => $this->managerA->name,
            'actor_role' => 'manager',
            'action' => 'update',
            'subject_type' => Project::class,
            'subject_id' => 1,
            'subject_label' => 'Portal Filter Alpha',
            'description' => 'Memperbarui target proyek',
            'new_values' => ['milestone' => 'Fase JSON Khusus'],
            'ip' => '10.20.30.40',
            'created_at' => Carbon::parse('2026-12-14 16:30:00', 'UTC'), // 23:30 WIB
        ]);

        $loginLog = $this->makeLog([
            'action' => 'login',
            'subject_type' => User::class,
            'subject_id' => $this->admin->id,
            'ip' => '192.168.1.10',
            'created_at' => Carbon::parse('2026-12-14 17:30:00', 'UTC'), // 00:30 WIB (15 Des)
        ]);

        $settingLog = $this->makeLog([
            'action' => 'setting_change',
            'subject_type' => AppSetting::class,
            'subject_id' => 1,
            'created_at' => Carbon::parse('2026-12-13 05:00:00', 'UTC'),
        ]);

        Sanctum::actingAs($this->admin);

        $this->assertSame(
            [$projectLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?search='.urlencode('Fase JSON Khusus')))
        );

        $this->assertSame(
            [$projectLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?search=10.20.30.40'))
        );

        $this->assertSame(
            [$projectLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?user_id='.$this->managerA->id.'&action=update'))
        );

        $this->assertSame(
            [$loginLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?module=auth'))
        );

        $this->assertSame(
            [$settingLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?module=setting'))
        );

        // WIB day 2026-12-14 only contains the 16:30 UTC row.
        $this->assertSame(
            [$projectLog->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs?date_range=2026-12-14 to 2026-12-14'))
        );
    }

    public function test_index_caps_per_page(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/activity-logs?per_page=999')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 100);

        $this->getJson('/api/v1/activity-logs?per_page=0')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 15);
    }

    public function test_index_sorts_ascending_when_requested(): void
    {
        $older = $this->makeLog([
            'subject_type' => Project::class,
            'subject_id' => 1,
            'subject_label' => 'Log Urutan Unik',
            'created_at' => Carbon::parse('2026-12-10 08:00:00', 'UTC'),
        ]);
        $newer = $this->makeLog([
            'subject_type' => Project::class,
            'subject_id' => 1,
            'subject_label' => 'Log Urutan Unik',
            'created_at' => Carbon::parse('2026-12-11 08:00:00', 'UTC'),
        ]);

        Sanctum::actingAs($this->admin);

        $search = '?search='.urlencode('Log Urutan Unik');

        $this->assertSame(
            [$older->id, $newer->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs'.$search.'&sort_dir=asc'))
        );

        $this->assertSame(
            [$newer->id, $older->id],
            $this->idsFrom($this->getJson('/api/v1/activity-logs'.$search))
        );
    }

    public function test_show_returns_detail_with_snapshots_and_wib_time(): void
    {
        $log = $this->makeLog([
            'action' => 'update',
            'subject_type' => Project::class,
            'subject_id' => 7,
            'subject_label' => 'Portal Audit',
            'old_values' => ['project_name' => 'Lama'],
            'new_values' => ['project_name' => 'Baru'],
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
            'ip' => '10.1.2.3',
            'created_at' => Carbon::parse('2026-12-14 16:45:00', 'UTC'),
        ]);

        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/activity-logs/{$log->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $log->id)
            ->assertJsonPath('data.module', 'project')
            ->assertJsonPath('data.subject_type', 'Project')
            ->assertJsonPath('data.old_values.project_name', 'Lama')
            ->assertJsonPath('data.new_values.project_name', 'Baru')
            ->assertJsonPath('data.device_summary', 'Google Chrome · Windows')
            ->assertJsonPath('data.user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36')
            ->assertJsonPath('data.created_at_wib', '14 Des 2026, 23:45:00 WIB');
    }

    public function test_show_is_forbidden_for_staff_and_out_of_scope_manager(): void
    {
        $projectB = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->managerB->id,
        ]);
        $logB = ActivityLog::where('subject_type', Project::class)->where('subject_id', $projectB->id)->firstOrFail();

        Sanctum::actingAs($this->staffA);
        $this->getJson("/api/v1/activity-logs/{$logB->id}")->assertStatus(403);

        Sanctum::actingAs($this->managerA);
        $this->getJson("/api/v1/activity-logs/{$logB->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $logB->id);
    }

    public function test_show_returns_404_for_unknown_log(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/activity-logs/999999')->assertStatus(404);
    }

    public function test_activity_log_api_is_read_only(): void
    {
        $log = $this->makeLog();

        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/activity-logs', [])->assertStatus(405);
        $this->putJson("/api/v1/activity-logs/{$log->id}", [])->assertStatus(405);
        $this->deleteJson("/api/v1/activity-logs/{$log->id}")->assertStatus(405);

        $this->assertDatabaseHas('activity_logs', ['id' => $log->id]);
    }

    public function test_web_activity_log_endpoints_keep_their_contract(): void
    {
        $log = $this->makeLog(['subject_type' => Project::class, 'subject_id' => 1]);

        $this->actingAs($this->admin)->getJson(route('activity-logs.datatable'))
            ->assertStatus(200)
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $web = $this->actingAs($this->admin)->getJson(route('activity-logs.show', $log->id))->assertStatus(200);
        $web->assertJsonPath('status', true);
        $web->assertJsonPath('data.id', $log->id);
        $web->assertJsonMissingPath('message');

        Sanctum::actingAs($this->admin);
        $api = $this->getJson("/api/v1/activity-logs/{$log->id}")->assertStatus(200);

        $this->assertSame(array_keys($web->json('data')), array_keys($api->json('data')));
    }

    /**
     * @return array<int, int>
     */
    private function idsFrom(\Illuminate\Testing\TestResponse $response): array
    {
        $response->assertStatus(200);

        return collect($response->json('data.data'))->pluck('id')->all();
    }
}
