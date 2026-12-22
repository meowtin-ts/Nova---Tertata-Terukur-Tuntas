<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'category' => 'backend',
            'manager_id' => $this->manager->id,
        ]);
    }

    public function test_login_and_me_return_category_and_current_permissions(): void
    {
        $staff = User::factory()->create([
            'email' => 'mobile-rbac@example.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'staff',
            'category' => 'frontend',
            'manager_id' => $this->manager->id,
        ]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'mobile-rbac@example.test',
            'password' => 'rahasia123',
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.role', 'staff')
            ->assertJsonPath('data.user.category', 'frontend');

        $permissions = $login->json('data.user.permissions');
        $this->assertContains('manage_mom', $permissions);
        $this->assertContains('view_projects', $permissions);
        $this->assertNotContains('manage_permissions', $permissions);

        Sanctum::actingAs($staff);
        $me = $this->getJson('/api/v1/me')->assertStatus(200)
            ->assertJsonPath('data.category', 'frontend');
        $this->assertEqualsCanonicalizing($permissions, $me->json('data.permissions'));
    }

    public function test_access_control_endpoints_require_manage_permissions(): void
    {
        $this->getJson('/api/v1/access-control')->assertStatus(401);

        Sanctum::actingAs($this->staff);
        $this->getJson('/api/v1/access-control')
            ->assertStatus(403)
            ->assertJsonPath('status', false);
        $this->putJson('/api/v1/access-control', [
            'permissions' => ['manager' => [], 'staff' => []],
        ])->assertStatus(403)->assertJsonPath('status', false);

        Sanctum::actingAs($this->manager);
        $response = $this->getJson('/api/v1/access-control')->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.roles.0', 'manager')
            ->assertJsonPath('data.roles.1', 'staff');

        $this->assertContains('manage_permissions', $response->json('data.matrix.manager'));
        $this->assertArrayHasKey('manage_clients', $response->json('data.catalog.clients.permissions'));
    }

    public function test_manager_can_update_permissions_and_api_enforces_them(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->putJson('/api/v1/access-control', [
            'permissions' => [
                'manager' => ['view_dashboard'],
                'staff' => ['view_dashboard', 'view_projects', 'manage_clients'],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('status', true);

        // Manager always keeps manage_permissions.
        $this->assertEqualsCanonicalizing(
            ['view_dashboard', 'manage_permissions'],
            $response->json('data.matrix.manager')
        );
        $this->assertEqualsCanonicalizing(
            ['view_dashboard', 'view_projects', 'manage_clients'],
            $response->json('data.matrix.staff')
        );

        $this->assertTrue($this->staff->fresh()->hasPermission('manage_clients'));
        $this->assertFalse($this->staff->fresh()->hasPermission('view_clients'));
        $this->assertFalse($this->staff->fresh()->hasPermission('manage_mom'));

        Sanctum::actingAs($this->staff);

        $client = Client::factory()->create();

        // No view_mom: list and write MoM are blocked.
        $this->getJson('/api/v1/minutes-of-meeting')->assertStatus(403);
        $this->postJson('/api/v1/minutes-of-meeting', [])->assertStatus(403);

        // manage_clients allows write, but view_clients is revoked for read.
        $this->getJson('/api/v1/clients')->assertStatus(403);
        $this->postJson('/api/v1/clients', ['client_name' => 'PT Mobile'])->assertStatus(201);

        // view_projects allows read, but manage_projects is still blocked.
        $this->getJson('/api/v1/projects')->assertStatus(200);
        $this->postJson('/api/v1/projects', [
            'project_name' => 'Tidak Boleh',
            'client_id' => $client->id,
        ])->assertStatus(403);
    }

    public function test_access_control_rejects_unknown_permission_key(): void
    {
        Sanctum::actingAs($this->manager);

        $this->putJson('/api/v1/access-control', [
            'permissions' => [
                'manager' => ['view_dashboard'],
                'staff' => ['permission_yang_tidak_ada'],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['permissions.staff.0']);
    }
}
