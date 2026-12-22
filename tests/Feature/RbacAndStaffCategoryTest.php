<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndStaffCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);
    }

    public function test_admin_role_is_rejected_when_creating_or_updating_user(): void
    {
        $this->actingAs($this->manager)->postJson(route('user-management.store'), [
            'name' => 'Mantan Admin',
            'email' => 'mantanadmin@example.test',
            'password' => 'rahasia123',
            'role' => 'admin',
        ])->assertStatus(422)->assertJsonValidationErrors(['role']);

        $this->actingAs($this->manager)->putJson(route('user-management.update', $this->staff->id), [
            'name' => 'Coba Admin',
            'email' => $this->staff->email,
            'role' => 'admin',
        ])->assertStatus(422)->assertJsonValidationErrors(['role']);

        $this->assertDatabaseMissing('users', ['role' => 'admin']);
    }

    public function test_staff_category_dropdown_and_persistence(): void
    {
        $this->actingAs($this->manager)->get(route('user-management.create'))
            ->assertStatus(200)
            ->assertSee('name="category"', false)
            ->assertSee('value="frontend"', false)
            ->assertSee('value="backend"', false)
            ->assertSee('value="fullstack"', false)
            ->assertDontSee('value="admin"', false);

        $this->actingAs($this->manager)->postJson(route('user-management.store'), [
            'name' => 'Dev Backend',
            'email' => 'backend@example.test',
            'password' => 'rahasia123',
            'role' => 'staff',
            'category' => 'backend',
            'manager_id' => $this->manager->id,
        ])->assertStatus(200)->assertJsonPath('status', 'success');

        $created = User::where('email', 'backend@example.test')->firstOrFail();
        $this->assertSame('backend', $created->category);

        $this->actingAs($this->manager)->putJson(route('user-management.update', $created->id), [
            'name' => 'Dev Fullstack',
            'email' => $created->email,
            'role' => 'staff',
            'category' => 'fullstack',
            'manager_id' => $this->manager->id,
        ])->assertStatus(200);

        $this->assertSame('fullstack', $created->fresh()->category);

        // Kategori tidak valid ditolak.
        $this->actingAs($this->manager)->putJson(route('user-management.update', $this->staff->id), [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'role' => 'staff',
            'category' => 'designer',
        ])->assertStatus(422)->assertJsonValidationErrors(['category']);

        // Manager tidak menyimpan kategori staff.
        $this->actingAs($this->manager)->postJson(route('user-management.store'), [
            'name' => 'Manajer Baru',
            'email' => 'manajerbaru@example.test',
            'password' => 'rahasia123',
            'role' => 'manager',
            'category' => 'backend',
        ])->assertStatus(200);

        $this->assertNull(User::where('email', 'manajerbaru@example.test')->firstOrFail()->category);
    }

    public function test_access_control_page_picks_user_then_grants_permissions(): void
    {
        $client = Client::factory()->create();
        $otherStaff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);

        $this->actingAs($this->staff)->get(route('access-control.index'))->assertStatus(403);

        // Halaman menampilkan pilihan user lebih dulu, bukan kolom role.
        $this->actingAs($this->manager)->get(route('access-control.index', ['user' => $this->staff->id]))
            ->assertStatus(200)
            ->assertSee('Hak Akses User')
            ->assertSee('Pilih User')
            ->assertSee($this->staff->name)
            ->assertSee($otherStaff->name)
            ->assertSee('name="user_id"', false)
            ->assertSee('manage_clients');

        // Default staff tidak punya izin manage_clients.
        $this->actingAs($this->staff)->getJson(route('client.edit', $client->id))->assertStatus(403);

        $this->actingAs($this->manager)->put(route('access-control.update'), [
            'user_id' => $this->staff->id,
            'permissions' => ['view_dashboard', 'view_projects', 'manage_clients'],
        ])->assertRedirect(route('access-control.index', ['user' => $this->staff->id]));

        $staff = $this->staff->fresh();
        $this->assertTrue($staff->hasPermission('manage_clients'));
        $this->assertFalse($staff->hasPermission('view_clients'));

        // User lain tidak ikut berubah.
        $this->assertFalse($otherStaff->fresh()->hasPermission('manage_clients'));

        $this->actingAs($staff)->getJson(route('client.edit', $client->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->actingAs($staff)->get(route('client'))->assertStatus(403);

        // Cabut kembali izin staff.
        $this->actingAs($this->manager)->put(route('access-control.update'), [
            'user_id' => $this->staff->id,
            'permissions' => [],
        ])->assertRedirect(route('access-control.index', ['user' => $this->staff->id]));

        $this->assertFalse($this->staff->fresh()->hasPermission('manage_clients'));
        $this->actingAs($this->staff)->getJson(route('client.edit', $client->id))->assertStatus(403);

        // Manager selalu mempertahankan manage_permissions agar tidak terkunci.
        $this->actingAs($this->manager)->put(route('access-control.update'), [
            'user_id' => $this->manager->id,
            'permissions' => ['view_dashboard'],
        ])->assertRedirect(route('access-control.index', ['user' => $this->manager->id]));

        $manager = $this->manager->fresh();
        $this->assertTrue($manager->hasPermission('manage_permissions'));
        $this->assertTrue($manager->hasPermission('view_dashboard'));
        $this->assertFalse($manager->hasPermission('manage_users'));
    }
}
