<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Guards that the shared ClientService keeps the web and API behaviour intact.
 */
class ClientWebApiParityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager']);
    }

    public function test_web_datatable_keeps_search_status_type_and_sort_support(): void
    {
        $alpha = Client::factory()->create(['client_name' => 'PT Alpha', 'status' => 'active', 'client_type' => 'Swasta']);
        Client::factory()->create(['client_name' => 'Dinas Beta', 'status' => 'inactive', 'client_type' => 'Pemerintah']);

        $search = $this->actingAs($this->admin)->getJson(route('client.datatable').'?search[value]=Alpha');
        $search->assertStatus(200);
        $this->assertSame(1, $search->json('recordsFiltered'));
        $this->assertSame('PT Alpha', $search->json('data.0.client_name'));

        $filtered = $this->actingAs($this->admin)->getJson(route('client.datatable').'?status=inactive&client_type=Pemerintah');
        $this->assertSame(1, $filtered->json('recordsFiltered'));
        $this->assertSame('Dinas Beta', $filtered->json('data.0.client_name'));

        $all = $this->actingAs($this->admin)->getJson(route('client.datatable'));
        $this->assertSame(2, $all->json('recordsTotal'));
        $this->assertSame(2, $all->json('recordsFiltered'));

        $sorted = $this->actingAs($this->admin)->getJson(route('client.datatable').'?sort=desc');
        $this->assertSame('PT Alpha', $sorted->json('data.0.client_name'));

        // Status column is still rendered as a badge by the datatable, not raw text.
        $this->assertStringContainsString('badge-light-success', $all->json('data.0.status'));
    }

    public function test_web_delete_guard_still_returns_422_for_client_with_projects(): void
    {
        $client = Client::factory()->create();
        Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->admin->id]);

        $this->actingAs($this->admin)->deleteJson(route('client.destroy', $client->id))
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_web_store_generates_code_and_update_returns_fresh_model(): void
    {
        $store = $this->actingAs($this->admin)->postJson(route('client.store'), [
            'client_name' => 'PT Gamma',
            'client_type' => 'Swasta',
        ]);

        $store->assertStatus(200)->assertJsonPath('status', true);
        $this->assertStringStartsWith('CL-', $store->json('data.client_code'));

        $id = $store->json('data.id');

        $this->actingAs($this->admin)->putJson(route('client.update', $id), [
            'client_name' => 'PT Gamma Baru',
            'status' => 'inactive',
        ])->assertStatus(200)
            ->assertJsonPath('data.client_name', 'PT Gamma Baru')
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_web_show_and_api_show_return_the_same_project_payload(): void
    {
        $client = Client::factory()->create();
        Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->admin->id]);

        $web = $this->actingAs($this->admin)->getJson(route('client.show', $client->id))->assertStatus(200);
        Sanctum::actingAs($this->admin);
        $api = $this->getJson("/api/v1/clients/{$client->id}")->assertStatus(200);

        $this->assertSame(
            array_keys($web->json('data.projects.0')),
            array_keys($api->json('data.projects.0')),
        );
        $this->assertSame(
            $web->json('data.projects.0.id'),
            $api->json('data.projects.0.id'),
        );
    }

    public function test_api_listing_and_web_datatable_return_same_clients_for_same_filter(): void
    {
        Client::factory()->create(['client_name' => 'PT Alpha', 'status' => 'active']);
        Client::factory()->create(['client_name' => 'PT Delta', 'status' => 'active']);
        Client::factory()->create(['client_name' => 'Dinas Beta', 'status' => 'inactive']);

        $web = $this->actingAs($this->admin)->getJson(route('client.datatable').'?status=active');
        $this->assertSame(2, $web->json('recordsFiltered'));

        Sanctum::actingAs($this->admin);
        $api = $this->getJson('/api/v1/clients?status=active')->assertStatus(200);
        $this->assertSame(2, $api->json('data.total'));
    }
}
