<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Role guard untuk API (sama aturannya dengan middleware "role" di web).
 */
class ApiRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);
    }

    public function test_guest_gets_401_json_without_redirect(): void
    {
        foreach ([
            ['post', '/api/v1/projects'],
            ['put', '/api/v1/projects/1'],
            ['delete', '/api/v1/projects/1'],
            ['get', '/api/v1/activity-logs'],
            ['get', '/api/v1/manager-report'],
            ['post', '/api/v1/manager-report/send'],
            ['get', '/api/v1/users'],
            ['put', '/api/v1/dashboard/targets/1/toggle'],
        ] as [$method, $url]) {
            $response = $this->json(strtoupper($method), $url);

            $response->assertStatus(401);
            $response->assertJsonPath('message', 'Unauthenticated.');
        }
    }

    public function test_staff_cannot_write_projects(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
        ]);

        Sanctum::actingAs($this->staff);

        $this->postJson('/api/v1/projects', [
            'project_name' => 'Tidak Boleh',
            'client_id' => $client->id,
        ])->assertStatus(403)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Anda tidak memiliki hak akses.');

        $this->putJson("/api/v1/projects/{$project->id}", [
            'project_name' => 'Diubah Staff',
            'client_id' => $client->id,
        ])->assertStatus(403)->assertJsonPath('status', false);

        $this->deleteJson("/api/v1/projects/{$project->id}")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'project_name' => $project->project_name]);
    }

    public function test_staff_can_still_read_projects(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
        ]);
        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $this->staff->id,
        ]);

        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/projects')->assertStatus(200)->assertJsonPath('status', true);
        $this->getJson("/api/v1/projects/{$project->id}")->assertStatus(200)->assertJsonPath('status', true);
    }

    public function test_admin_and_manager_can_still_write_projects(): void
    {
        $client = Client::factory()->create();

        Sanctum::actingAs($this->manager);
        $this->postJson('/api/v1/projects', [
            'project_name' => 'Project Manager',
            'client_id' => $client->id,
        ])->assertStatus(201);

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/v1/projects', [
            'project_name' => 'Project Admin',
            'client_id' => $client->id,
        ])->assertStatus(201);
    }

    public function test_staff_cannot_access_activity_logs(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/activity-logs')
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->getJson('/api/v1/activity-logs/1')
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_staff_cannot_access_manager_report(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/manager-report')
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->postJson('/api/v1/manager-report/send', ['admin_id' => 'all'])
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_staff_still_can_view_own_user_detail_but_not_list(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/users')
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->getJson("/api/v1/users/{$this->staff->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_staff_cannot_toggle_other_users_task_target(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
            'progress' => 100,
        ]);
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $this->manager->id,
            'status' => 'planning',
        ]);

        Sanctum::actingAs($this->staff);

        $this->putJson("/api/v1/dashboard/targets/{$task->id}/toggle", ['completed' => true])
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('project_tasks', ['id' => $task->id, 'status' => 'planning']);
    }

    public function test_assigned_staff_can_toggle_own_task_target(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
            'progress' => 100,
        ]);
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $this->staff->id,
            'status' => 'planning',
        ]);

        Sanctum::actingAs($this->staff);

        $this->putJson("/api/v1/dashboard/targets/{$task->id}/toggle", ['completed' => true])
            ->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_role_middleware_allows_missing_project_to_reach_404_for_allowed_role(): void
    {
        $client = Client::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->putJson('/api/v1/projects/999999', [
            'project_name' => 'Hilang',
            'client_id' => $client->id,
        ])->assertStatus(404);
    }
}
