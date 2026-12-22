<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiClientTest extends TestCase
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

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/v1/clients')->assertStatus(401);
    }

    public function test_index_returns_paginated_clients_for_staff(): void
    {
        Client::factory()->count(3)->create();
        Sanctum::actingAs($this->staff);

        $response = $this->getJson('/api/v1/clients');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['data', 'current_page', 'per_page', 'total'],
            ]);

        $this->assertCount(3, $response->json('data.data'));
    }

    public function test_index_supports_search_status_type_and_pagination(): void
    {
        Client::factory()->create(['client_name' => 'PT Maju Jaya', 'status' => 'active', 'client_type' => 'Swasta']);
        Client::factory()->create(['client_name' => 'Dinas Pendidikan', 'status' => 'inactive', 'client_type' => 'Pemerintah']);
        Client::factory()->create(['client_name' => 'PT Lain', 'status' => 'active', 'client_type' => 'Swasta']);

        Sanctum::actingAs($this->staff);

        $search = $this->getJson('/api/v1/clients?search=Maju')->assertStatus(200);
        $this->assertSame(1, $search->json('data.total'));

        $filtered = $this->getJson('/api/v1/clients?status=active&client_type=Swasta')->assertStatus(200);
        $this->assertSame(2, $filtered->json('data.total'));

        $paged = $this->getJson('/api/v1/clients?per_page=2')->assertStatus(200);
        $this->assertSame(2, $paged->json('data.per_page'));
        $this->assertCount(2, $paged->json('data.data'));
    }

    public function test_show_returns_client_with_projects(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->admin->id]);

        Sanctum::actingAs($this->staff);

        $this->getJson("/api/v1/clients/{$client->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $client->id)
            ->assertJsonPath('data.projects.0.id', $project->id);
    }

    public function test_show_returns_404_for_missing_client(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/clients/999999')->assertStatus(404);
    }

    public function test_admin_can_store_client_with_auto_generated_code(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/clients', [
            'client_name' => 'PT Contoh Baru',
            'client_type' => 'Swasta',
            'pic_name' => 'Budi',
            'email' => 'budi@contoh.test',
            'phone' => '08123456789',
            'address' => 'Jl. Contoh 1',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.client_code', 'CL-001');

        $this->assertDatabaseHas('clients', [
            'client_name' => 'PT Contoh Baru',
            'client_code' => 'CL-001',
            'status' => 'active',
        ]);
    }

    public function test_store_validation_fails_without_client_name(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/clients', ['client_type' => 'Swasta'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_name']);
    }

    public function test_store_is_forbidden_for_staff(): void
    {
        Sanctum::actingAs($this->staff);

        $this->postJson('/api/v1/clients', ['client_name' => 'PT Tidak Boleh'])
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseMissing('clients', ['client_name' => 'PT Tidak Boleh']);
    }

    public function test_manager_can_update_client(): void
    {
        $client = Client::factory()->create(['client_name' => 'Nama Lama', 'status' => 'active']);

        Sanctum::actingAs($this->manager);

        $this->putJson("/api/v1/clients/{$client->id}", [
            'client_name' => 'Nama Baru',
            'status' => 'inactive',
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.client_name', 'Nama Baru')
            ->assertJsonPath('data.status', 'inactive');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'client_name' => 'Nama Baru',
            'status' => 'inactive',
        ]);
    }

    public function test_update_requires_client_name(): void
    {
        $client = Client::factory()->create();

        Sanctum::actingAs($this->admin);

        $this->putJson("/api/v1/clients/{$client->id}", ['status' => 'inactive'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['client_name']);
    }

    public function test_update_is_forbidden_for_staff(): void
    {
        $client = Client::factory()->create(['client_name' => 'Tetap']);

        Sanctum::actingAs($this->staff);

        $this->putJson("/api/v1/clients/{$client->id}", ['client_name' => 'Diubah'])
            ->assertStatus(403);

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'client_name' => 'Tetap']);
    }

    public function test_destroy_deletes_client_without_projects(): void
    {
        $client = Client::factory()->create();

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/clients/{$client->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_destroy_is_blocked_when_client_has_projects(): void
    {
        $client = Client::factory()->create();
        Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->admin->id]);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/clients/{$client->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_destroy_is_forbidden_for_staff(): void
    {
        $client = Client::factory()->create();

        Sanctum::actingAs($this->staff);

        $this->deleteJson("/api/v1/clients/{$client->id}")->assertStatus(403);

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }
}
