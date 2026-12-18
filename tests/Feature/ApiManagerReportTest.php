<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiManagerReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/v1/manager-report')->assertStatus(401);
    }

    public function test_index_is_forbidden_for_staff(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/manager-report')->assertStatus(403);
    }

    public function test_index_returns_report_data_for_manager_and_admin(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->getJson('/api/v1/manager-report');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'stats',
                    'statusSegments',
                    'clients',
                    'projects',
                    'admins',
                ],
            ])
            ->assertJsonMissingPath('data.breadcrumb')
            ->assertJsonMissingPath('data.reportFilters')
            ->assertJsonMissingPath('data.managerReportConfigJson');

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/manager-report')->assertStatus(200);
    }

    public function test_manager_can_send_report_to_admin(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->postJson('/api/v1/manager-report/send', [
            'admin_id' => 'all',
            'note' => 'Progres minggu ini lancar.',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.sent_count', 1);
    }

    public function test_staff_and_admin_cannot_send_report(): void
    {
        Sanctum::actingAs($this->staff);
        $this->postJson('/api/v1/manager-report/send', ['admin_id' => 'all'])
            ->assertStatus(403);

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/v1/manager-report/send', ['admin_id' => 'all'])
            ->assertStatus(403);
    }

    public function test_send_validates_payload(): void
    {
        Sanctum::actingAs($this->manager);

        $this->postJson('/api/v1/manager-report/send', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['admin_id']);
    }
}

