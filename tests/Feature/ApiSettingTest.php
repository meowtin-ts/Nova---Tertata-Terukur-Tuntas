<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected User $staffB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);
        $this->staffB = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/settings/preferences')->assertStatus(401);
        $this->putJson('/api/v1/settings/preferences', ['theme' => 'dark'])->assertStatus(401);
        $this->deleteJson('/api/v1/settings/preferences')->assertStatus(401);
        $this->getJson('/api/v1/settings/app')->assertStatus(401);
        $this->postJson('/api/v1/settings/app', [])->assertStatus(401);
        $this->getJson('/api/v1/settings/app/1')->assertStatus(401);
        $this->putJson('/api/v1/settings/app/1', [])->assertStatus(401);
        $this->deleteJson('/api/v1/settings/app/1')->assertStatus(401);
    }

    public function test_preferences_return_defaults_for_new_user(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/settings/preferences')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.theme', 'light')
            ->assertJsonPath('data.language', 'id');
    }

    public function test_user_can_update_own_preferences(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/settings/preferences', [
            'theme' => 'dark',
            'language' => 'en',
            'items_per_page' => 25,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.theme', 'dark')
            ->assertJsonPath('data.language', 'en')
            ->assertJsonPath('data.items_per_page', 25);

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $this->staff->id,
            'theme' => 'dark',
            'language' => 'en',
            'items_per_page' => 25,
        ]);
    }

    public function test_preferences_update_validates_input(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/settings/preferences', [
            'theme' => 'neon',
            'items_per_page' => 7,
            'music_volume' => 5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['theme', 'items_per_page', 'music_volume']);
    }

    public function test_preferences_are_isolated_per_user(): void
    {
        Sanctum::actingAs($this->staff);
        $this->putJson('/api/v1/settings/preferences', ['theme' => 'dark'])->assertStatus(200);

        Sanctum::actingAs($this->staffB);
        $this->getJson('/api/v1/settings/preferences')
            ->assertStatus(200)
            ->assertJsonPath('data.theme', 'light');

        $this->assertDatabaseHas('user_settings', ['user_id' => $this->staff->id, 'theme' => 'dark']);
        $this->assertDatabaseMissing('user_settings', ['user_id' => $this->staffB->id, 'theme' => 'dark']);
    }

    public function test_user_can_reset_own_preferences(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/settings/preferences', [
            'theme' => 'dark',
            'items_per_page' => 50,
        ])->assertStatus(200);

        $this->deleteJson('/api/v1/settings/preferences')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.theme', 'light')
            ->assertJsonPath('data.items_per_page', 10);
    }

    public function test_staff_cannot_manage_app_settings(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson('/api/v1/settings/app')
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->postJson('/api/v1/settings/app', [
            'setting_key' => 'foo',
            'setting_label' => 'Foo',
            'setting_group' => 'general',
        ])->assertStatus(403);

        $setting = AppSetting::create([
            'setting_key' => 'foo',
            'setting_label' => 'Foo',
            'setting_value' => 'bar',
            'setting_group' => 'general',
            'is_system' => false,
        ]);

        $this->getJson("/api/v1/settings/app/{$setting->id}")->assertStatus(403);
        $this->putJson("/api/v1/settings/app/{$setting->id}", [
            'setting_label' => 'Bar',
            'setting_group' => 'general',
        ])->assertStatus(403);
        $this->deleteJson("/api/v1/settings/app/{$setting->id}")->assertStatus(403);

        $this->assertDatabaseHas('app_settings', ['id' => $setting->id]);
    }

    public function test_admin_and_manager_can_list_app_settings_with_pagination_and_filter(): void
    {
        AppSetting::create([
            'setting_key' => 'alpha_key',
            'setting_label' => 'Alpha',
            'setting_value' => '1',
            'setting_group' => 'general',
            'is_system' => false,
        ]);
        AppSetting::create([
            'setting_key' => 'beta_key',
            'setting_label' => 'Beta',
            'setting_value' => '2',
            'setting_group' => 'project',
            'is_system' => false,
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/v1/settings/app?per_page=1');
        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['data', 'current_page', 'per_page', 'total']])
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.per_page', 1);

        $filtered = $this->getJson('/api/v1/settings/app?setting_group=project');
        $filtered->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.setting_key', 'beta_key');

        $searched = $this->getJson('/api/v1/settings/app?search=alpha');
        $searched->assertStatus(200)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.setting_key', 'alpha_key');

        Sanctum::actingAs($this->manager);
        $this->getJson('/api/v1/settings/app')->assertStatus(200);
    }

    public function test_admin_can_create_show_update_delete_app_setting(): void
    {
        Sanctum::actingAs($this->admin);

        $created = $this->postJson('/api/v1/settings/app', [
            'setting_key' => 'custom_key',
            'setting_label' => 'Custom',
            'setting_value' => 'v1',
            'setting_group' => 'general',
            'description' => 'Deskripsi',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.setting_key', 'custom_key')
            ->assertJsonPath('data.is_system', false);

        $id = $created->json('data.id');

        $this->getJson("/api/v1/settings/app/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('data.setting_key', 'custom_key');

        $this->putJson("/api/v1/settings/app/{$id}", [
            'setting_label' => 'Custom Baru',
            'setting_value' => 'v2',
            'setting_group' => 'project',
        ])->assertStatus(200)
            ->assertJsonPath('data.setting_label', 'Custom Baru')
            ->assertJsonPath('data.setting_value', 'v2')
            ->assertJsonPath('data.setting_group', 'project');

        $this->deleteJson("/api/v1/settings/app/{$id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('app_settings', ['id' => $id]);
    }

    public function test_store_app_setting_validates_payload(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/settings/app', [
            'setting_key' => 'bad key!',
            'setting_group' => 'unknown',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['setting_key', 'setting_label', 'setting_group']);
    }

    public function test_system_app_setting_cannot_be_deleted(): void
    {
        $system = AppSetting::create([
            'setting_key' => 'workspace_name',
            'setting_label' => 'Nama Workspace',
            'setting_value' => 'Nova',
            'setting_group' => 'general',
            'is_system' => true,
        ]);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/settings/app/{$system->id}")
            ->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Pengaturan sistem inti tidak dapat dihapus.');

        $this->assertDatabaseHas('app_settings', ['id' => $system->id]);
    }

    public function test_app_setting_not_found_returns_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/settings/app/999999')->assertStatus(404);
        $this->putJson('/api/v1/settings/app/999999', [
            'setting_label' => 'X',
            'setting_group' => 'general',
        ])->assertStatus(404);
        $this->deleteJson('/api/v1/settings/app/999999')->assertStatus(404);
    }
}
