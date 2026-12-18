<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiUserManagementTest extends TestCase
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
        $this->getJson('/api/v1/users')->assertStatus(401);
    }

    public function test_admin_can_list_users(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['data', 'current_page', 'per_page', 'total'],
            ]);

        $this->assertSame(3, $response->json('data.total'));
    }

    public function test_index_supports_role_and_manager_staff_filter(): void
    {
        Sanctum::actingAs($this->admin);

        $managers = $this->getJson('/api/v1/users?role=manager')->assertStatus(200);
        $this->assertSame(1, $managers->json('data.total'));

        $managerStaff = $this->getJson('/api/v1/users?role=manager_staff')->assertStatus(200);
        $this->assertSame(2, $managerStaff->json('data.total'));

        $search = $this->getJson('/api/v1/users?search='.urlencode($this->staff->email))->assertStatus(200);
        $this->assertSame(1, $search->json('data.total'));
    }

    public function test_index_is_forbidden_for_staff(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/users')
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_admin_can_show_user_with_relations(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/users/{$this->staff->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $this->staff->id)
            ->assertJsonPath('data.manager.id', $this->manager->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_staff_can_only_view_own_profile(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson("/api/v1/users/{$this->staff->id}")->assertStatus(200);
        $this->getJson("/api/v1/users/{$this->admin->id}")->assertStatus(403);
    }

    public function test_show_returns_404_for_unknown_user(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/users/999999')->assertStatus(404);
    }

    public function test_admin_can_create_user(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/v1/users', [
            'name' => 'User Baru',
            'email' => 'baru@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'staff',
            'manager_id' => $this->manager->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.email', 'baru@example.test')
            ->assertJsonMissingPath('data.password');

        $created = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame('staff', $created->role);
        $this->assertSame($this->manager->id, $created->manager_id);
        $this->assertTrue(Hash::check('rahasia123', $created->getRawOriginal('password')));
        $this->assertNotEmpty($created->pic_user);
    }

    public function test_store_validation_errors_use_json_envelope(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/users', ['role' => 'staff'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_store_is_forbidden_for_manager(): void
    {
        Sanctum::actingAs($this->manager);

        $this->postJson('/api/v1/users', [
            'name' => 'Tidak Boleh',
            'email' => 'nope@example.test',
            'password' => 'rahasia123',
            'role' => 'staff',
        ])->assertStatus(403)->assertJsonPath('status', false);

        $this->assertDatabaseMissing('users', ['email' => 'nope@example.test']);
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $originalHash = $this->staff->getRawOriginal('password');

        Sanctum::actingAs($this->admin);

        $this->putJson("/api/v1/users/{$this->staff->id}", [
            'name' => 'Nama Diperbarui',
            'email' => $this->staff->email,
            'role' => 'staff',
            'manager_id' => $this->manager->id,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'Nama Diperbarui');

        $this->assertDatabaseHas('users', ['id' => $this->staff->id, 'name' => 'Nama Diperbarui']);
        $this->assertSame($originalHash, $this->staff->fresh()->getRawOriginal('password'));
    }

    public function test_update_of_admin_by_admin_is_forbidden(): void
    {
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($this->admin);

        $this->putJson("/api/v1/users/{$otherAdmin->id}", [
            'name' => 'Ganti',
            'email' => $otherAdmin->email,
            'role' => 'admin',
        ])->assertStatus(403)->assertJsonPath('status', false);

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'name' => $otherAdmin->name]);
    }

    public function test_manager_cannot_update_user(): void
    {
        Sanctum::actingAs($this->manager);

        $this->putJson("/api/v1/users/{$this->staff->id}", [
            'name' => 'Diubah Manager',
            'email' => $this->staff->email,
            'role' => 'staff',
        ])->assertStatus(403);
    }

    public function test_admin_can_delete_user_and_its_tokens(): void
    {
        $token = $this->staff->createToken('mobile');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/users/{$this->staff->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('users', ['id' => $this->staff->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_cannot_delete_self(): void
    {
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/users/{$this->admin->id}")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_delete_is_forbidden_for_manager(): void
    {
        Sanctum::actingAs($this->manager);

        $this->deleteJson("/api/v1/users/{$this->staff->id}")->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $this->staff->id]);
    }
}
