<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiProfileTest extends TestCase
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

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/v1/profile')->assertStatus(401);
    }

    public function test_show_returns_own_profile_with_stats(): void
    {
        Project::factory()->create(['client_id' => \App\Models\Client::factory()->create()->id, 'created_by' => $this->manager->id]);

        Sanctum::actingAs($this->manager);

        $response = $this->getJson('/api/v1/profile');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_own_profile', true)
            ->assertJsonPath('data.user.id', $this->manager->id)
            ->assertJsonStructure([
                'data' => [
                    'is_own_profile',
                    'user' => ['id', 'name', 'email', 'role', 'photo_url', 'banner_url'],
                    'stats' => ['project_count', 'completed_count', 'running_count', 'completion_rate'],
                    'recent_projects',
                ],
            ]);

        $this->assertSame(1, $response->json('data.stats.project_count'));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }

    public function test_show_does_not_leak_blade_presentation_keys(): void
    {
        Sanctum::actingAs($this->staff);

        $data = $this->getJson('/api/v1/profile')->assertStatus(200)->json('data');

        $this->assertArrayNotHasKey('breadcrumb', $data);
        $this->assertArrayNotHasKey('profileConfigJson', $data);
        $this->assertArrayNotHasKey('tracks', $data);
    }

    public function test_admin_can_view_other_user_profile(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/profile/{$this->staff->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.is_own_profile', false)
            ->assertJsonPath('data.user.id', $this->staff->id);
    }

    public function test_manager_can_view_staff_profile(): void
    {
        Sanctum::actingAs($this->manager);

        $this->getJson("/api/v1/profile/{$this->staff->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.user.id', $this->staff->id);
    }

    public function test_staff_cannot_view_other_user_profile(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson("/api/v1/profile/{$this->admin->id}")
            ->assertStatus(403);
    }

    public function test_show_unknown_user_returns_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/profile/999999')->assertStatus(404);
    }

    public function test_update_changes_name_email_and_pic(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'pic_user' => 'PICBARU',
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.pic_user', 'PICBARU');

        $this->assertDatabaseHas('users', [
            'id' => $this->staff->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
        ]);
    }

    public function test_update_rejects_duplicate_email(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/profile', [
            'name' => $this->staff->name,
            'email' => $this->admin->email,
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_update_requires_correct_current_password(): void
    {
        $this->staff->update(['password' => Hash::make('lama12345')]);

        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/profile', [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'current_password' => 'salah',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Password saat ini tidak sesuai.')
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_update_changes_password_with_correct_current_password(): void
    {
        $this->staff->update(['password' => Hash::make('lama12345')]);

        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/profile', [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'current_password' => 'lama12345',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertStatus(200)->assertJsonPath('status', true);

        $this->assertTrue(Hash::check('baru12345', $this->staff->fresh()->getRawOriginal('password')));
    }

    public function test_update_accepts_photo_and_banner_uploads(): void
    {
        Sanctum::actingAs($this->staff);

        $this->putJson('/api/v1/profile', [
            'name' => $this->staff->name,
            'email' => $this->staff->email,
            'photo' => UploadedFile::fake()->image('foto.png'),
            'banner' => UploadedFile::fake()->image('banner.png'),
            'photo_pos_x' => 40,
            'photo_zoom' => 1.5,
        ])->assertStatus(200)->assertJsonPath('status', true);

        $fresh = $this->staff->fresh();
        $this->assertNotNull($fresh->photo);
        $this->assertNotNull($fresh->banner);
        $this->assertSame(40.0, (float) $fresh->photo_pos_x);
        $this->assertSame(1.5, (float) $fresh->photo_zoom);
    }

    public function test_delete_photo_resets_and_reports_when_already_default(): void
    {
        Sanctum::actingAs($this->staff);

        $this->deleteJson('/api/v1/profile/photo')
            ->assertStatus(200)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Foto profil sudah default.');

        $this->staff->update(['photo' => 'users/foto.png', 'photo_zoom' => 2]);

        $this->deleteJson('/api/v1/profile/photo')
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $fresh = $this->staff->fresh();
        $this->assertNull($fresh->photo);
        $this->assertSame(50.0, (float) $fresh->photo_pos_x);
        $this->assertSame(1.0, (float) $fresh->photo_zoom);
    }

    public function test_delete_banner_resets_and_reports_when_already_default(): void
    {
        Sanctum::actingAs($this->staff);

        $this->deleteJson('/api/v1/profile/banner')
            ->assertStatus(200)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Banner profil sudah default.');

        $this->staff->update(['banner' => 'banners/banner.png', 'banner_zoom' => 2]);

        $this->deleteJson('/api/v1/profile/banner')
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $fresh = $this->staff->fresh();
        $this->assertNull($fresh->banner);
        $this->assertSame(50.0, (float) $fresh->banner_pos_y);
        $this->assertSame(1.0, (float) $fresh->banner_zoom);
    }

    public function test_web_profile_reset_endpoints_keep_their_contract(): void
    {
        $user = User::factory()->create(['role' => 'staff', 'photo' => 'users/a.png', 'banner' => 'banners/b.png']);

        $this->actingAs($user)->deleteJson(route('profile.photo.delete'))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertNull($user->fresh()->photo);

        $this->actingAs($user)->deleteJson(route('profile.banner.delete'))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertNull($user->fresh()->banner);

        // Already-default case still answers 200 with status false, like before.
        $this->actingAs($user)->deleteJson(route('profile.photo.delete'))
            ->assertStatus(200)
            ->assertJsonPath('status', false);
    }

    public function test_web_profile_index_matches_api_stats(): void
    {
        $client = \App\Models\Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
            'status' => 'completed',
        ]);
        // Profil staff sendiri menghitung project yang punya tugas untuknya.
        \App\Models\ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $this->staff->id,
        ]);

        $web = $this->actingAs($this->staff)->get(route('profile.index'));
        $web->assertStatus(200);

        $webData = app(\App\Services\ProfileService::class)
            ->buildProfileData($this->staff->fresh());

        Sanctum::actingAs($this->staff);
        $api = $this->getJson('/api/v1/profile')->assertStatus(200);

        $this->assertSame($webData['projectCount'], $api->json('data.stats.project_count'));
        $this->assertSame($webData['completedCount'], $api->json('data.stats.completed_count'));
        // round() menghasilkan float; JSON mengirimnya sebagai angka tanpa desimal.
        $this->assertEquals($webData['completionRate'], $api->json('data.stats.completion_rate'));
        $this->assertSame(1, $api->json('data.stats.project_count'));
        $this->assertSame(100, $api->json('data.stats.completion_rate'));
    }
}
