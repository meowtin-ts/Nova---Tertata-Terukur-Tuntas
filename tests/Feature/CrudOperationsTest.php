<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Project;
use App\Models\MinutesOfMeeting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected $admin, $manager, $staff, $client, $project;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['role' => 'manager', 'email' => 'admin@test.com']);
        $this->manager = User::factory()->create(['role' => 'manager', 'email' => 'manager@test.com']);
        $this->staff = User::factory()->create(['role' => 'staff', 'email' => 'staff@test.com', 'manager_id' => $this->manager->id]);
        
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->admin->id]);
    }

    /** @test */
    public function admin_can_create_project()
    {
        $data = [
            'project_code' => 'PRJ-TEST-001',
            'project_name' => 'Test Project',
            'client_id' => $this->client->id,
            'description' => 'Test description',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addMonths(3)->format('Y-m-d'),
            'status' => 'planning',
            'phase' => 'pra',
            'priority' => 'medium',
            'progress' => 0,
        ];

        $response = $this->actingAs($this->admin)->post(route('project.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'project_code' => 'PRJ-TEST-001',
            'project_name' => 'Test Project',
        ]);
    }

    /** @test */
    public function admin_can_update_project()
    {
        $data = [
            'project_code' => $this->project->project_code,
            'project_name' => 'Updated Project Name',
            'client_id' => $this->project->client_id,
            'description' => 'Updated description',
            'start_date' => $this->project->start_date->format('Y-m-d'),
            'end_date' => $this->project->end_date->format('Y-m-d'),
            'status' => 'running',
            'phase' => $this->project->phase,
            'priority' => $this->project->priority,
            'progress' => 50,
        ];

        $response = $this->actingAs($this->admin)->put(route('project.update', $this->project->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'id' => $this->project->id,
            'project_name' => 'Updated Project Name',
            'status' => 'running',
            'progress' => 50,
        ]);
    }

    /** @test */
    public function admin_can_soft_delete_project()
    {
        $response = $this->actingAs($this->admin)->delete(route('project.destroy', $this->project->id));
        
        $response->assertRedirect();
        $this->assertSoftDeleted('projects', ['id' => $this->project->id]);
        
        // Verify soft delete
        $this->assertDatabaseHas('projects', [
            'id' => $this->project->id,
        ]);
        $this->assertNotNull(Project::withTrashed()->find($this->project->id)->deleted_at);
    }

    /** @test */
    public function admin_can_create_client()
    {
        $data = [
            'client_code' => 'CL-TEST-001',
            'client_name' => 'Test Client Co.',
            'client_type' => 'Swasta',
            'pic_name' => 'John Doe',
            'email' => 'john@testclient.com',
            'phone' => '081234567890',
            'address' => 'Test Address 123',
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->post(route('client.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('clients', [
            'client_code' => 'CL-TEST-001',
            'client_name' => 'Test Client Co.',
            'pic_name' => 'John Doe',
        ]);
    }

    /** @test */
    public function admin_can_update_client()
    {
        $data = [
            'client_code' => $this->client->client_code,
            'client_name' => 'Updated Client Name',
            'client_type' => $this->client->client_type,
            'pic_name' => 'Jane Smith',
            'email' => $this->client->email,
            'phone' => $this->client->phone,
            'address' => 'Updated Address 456',
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->put(route('client.update', $this->client->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('clients', [
            'id' => $this->client->id,
            'client_name' => 'Updated Client Name',
            'pic_name' => 'Jane Smith',
            'address' => 'Updated Address 456',
        ]);
    }

    /** @test */
    public function admin_can_delete_client()
    {
        // Active project blocks deletion of $this->client; deleting a standalone client succeeds.
        $standaloneClient = Client::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('client.destroy', $standaloneClient->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('clients', ['id' => $standaloneClient->id]);
    }

    /** @test */
    public function admin_can_create_mom()
    {
        $data = [
            'project_id' => $this->project->id,
            'meeting_date' => now()->format('Y-m-d'),
            'meeting_time' => '14:00',
            'location' => 'Office Room A',
            'topic' => 'Project Kickoff Meeting',
            'participants' => ['Alice', 'Bob', 'Charlie'],
            'discussion_result' => 'Agreed on project timeline and deliverables',
            'developer_tasks' => [
                ['task' => 'Setup environment', 'deadline' => now()->addDays(7)->format('Y-m-d')],
            ],
            'client_tasks' => [
                ['task' => 'Provide access credentials', 'deadline' => now()->addDays(3)->format('Y-m-d')],
            ],
            'note' => 'Next meeting scheduled for next week',
        ];

        $response = $this->actingAs($this->admin)->post(route('minutes-of-meeting.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('minutes_of_meetings', [
            'project_id' => $this->project->id,
            'topic' => 'Project Kickoff Meeting',
            'location' => 'Office Room A',
        ]);
    }

    /** @test */
    public function admin_can_update_mom()
    {
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
        ]);

        $data = [
            'project_id' => $this->project->id,
            'meeting_date' => $mom->meeting_date->format('Y-m-d'),
            'meeting_time' => $mom->meeting_time,
            'location' => 'Updated Location',
            'topic' => 'Updated Topic',
            'participants' => ['Alice', 'Bob'],
            'discussion_result' => 'Updated discussion result',
            'developer_tasks' => [],
            'client_tasks' => [],
            'note' => 'Updated note',
        ];

        $response = $this->actingAs($this->admin)->put(route('minutes-of-meeting.update', $mom->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('minutes_of_meetings', [
            'id' => $mom->id,
            'location' => 'Updated Location',
            'topic' => 'Updated Topic',
        ]);
    }

    /** @test */
    public function admin_can_delete_mom()
    {
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('minutes-of-meeting.destroy', $mom->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('minutes_of_meetings', ['id' => $mom->id]);
    }

    /** @test */
    public function admin_can_create_user()
    {
        $data = [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'staff',
            'manager_id' => $this->manager->id,
        ];

        $response = $this->actingAs($this->admin)->post(route('user-management.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@test.com',
            'role' => 'staff',
        ]);
    }

    /** @test */
    public function admin_can_update_user()
    {
        $data = [
            'name' => 'Updated Staff Name',
            'email' => $this->staff->email,
            'role' => 'staff',
            'manager_id' => $this->manager->id,
        ];

        $response = $this->actingAs($this->admin)->put(route('user-management.update', $this->staff->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $this->staff->id,
            'name' => 'Updated Staff Name',
        ]);
    }

    /** @test */
    public function staff_cannot_create_project()
    {
        $data = [
            'project_code' => 'PRJ-STAFF-001',
            'project_name' => 'Staff Project',
            'client_id' => $this->client->id,
            'description' => 'Test',
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addMonths(3)->format('Y-m-d'),
            'status' => 'planning',
            'phase' => 'pra',
            'priority' => 'medium',
            'progress' => 0,
        ];

        $response = $this->actingAs($this->staff)->post(route('project.store'), $data);
        
        $response->assertForbidden();
        $this->assertDatabaseMissing('projects', ['project_code' => 'PRJ-STAFF-001']);
    }

    /** @test */
    public function staff_cannot_delete_project()
    {
        $response = $this->actingAs($this->staff)->delete(route('project.destroy', $this->project->id));
        
        $response->assertForbidden();
        $this->assertDatabaseHas('projects', ['id' => $this->project->id]);
    }

    /** @test */
    public function admin_can_view_details_across_modules()
    {
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('project.show', $this->project->id))->assertStatus(200);
        $this->actingAs($this->admin)->getJson(route('client.show', $this->client->id))->assertStatus(200)->assertJsonPath('status', true);
        $this->actingAs($this->admin)->get(route('minutes-of-meeting.show', $mom->id))->assertStatus(200);
        $this->actingAs($this->admin)->getJson(route('minutes-of-meeting.show', $mom->id))->assertStatus(200)->assertJsonPath('status', true);
        $this->actingAs($this->admin)->get(route('manager-report'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('user-management.show', $this->staff->id))->assertRedirect(route('profile.show', $this->staff->id));
        $this->actingAs($this->admin)->get(route('settings.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('profile.index'))->assertStatus(200);
    }

    /** @test */
    public function admin_can_delete_user()
    {
        $target = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);

        $response = $this->actingAs($this->admin)->deleteJson(route('user-management.destroy', $target->id));

        $response->assertStatus(200)->assertJsonPath('status', 'success');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    /** @test */
    public function user_can_crud_preferences_and_profile()
    {
        $this->actingAs($this->admin)->putJson(route('settings.preferences.update'), [
            'theme' => 'dark',
            'language' => 'su',
            'items_per_page' => 25,
            'notifications_enabled' => true,
            'email_notifications' => false,
        ])->assertStatus(200)->assertJsonPath('data.theme', 'dark');

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $this->admin->id,
            'theme' => 'dark',
            'language' => 'su',
            'items_per_page' => 25,
        ]);

        $this->actingAs($this->admin)->deleteJson(route('settings.preferences.reset'))
            ->assertStatus(200)
            ->assertJsonPath('data.theme', 'light');

        $this->actingAs($this->admin)->put(route('profile.update'), [
            'name' => 'Updated Admin Profile',
            'email' => $this->admin->email,
            'pic_user' => 'ADM',
        ])->assertRedirect(route('profile.index'));

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'name' => 'Updated Admin Profile',
            'pic_user' => 'ADM',
        ]);
    }

    /** @test */
    public function admin_can_crud_app_settings()
    {
        $createRes = $this->actingAs($this->admin)->postJson(route('settings.app.store'), [
            'setting_key' => 'custom_test_key',
            'setting_label' => 'Custom Test Setting',
            'setting_value' => 'value-1',
            'setting_group' => 'general',
            'description' => 'Test setting description',
        ]);

        $createRes->assertStatus(200)->assertJsonPath('status', true);
        $settingId = $createRes->json('data.id');

        $this->actingAs($this->admin)->getJson(route('settings.app.show', $settingId))
            ->assertStatus(200)
            ->assertJsonPath('data.setting_key', 'custom_test_key');

        $this->actingAs($this->admin)->putJson(route('settings.app.update', $settingId), [
            'setting_label' => 'Updated Test Setting',
            'setting_value' => 'value-2',
            'setting_group' => 'project',
            'description' => 'Updated description',
        ])->assertStatus(200)->assertJsonPath('data.setting_value', 'value-2');

        $this->actingAs($this->admin)->deleteJson(route('settings.app.destroy', $settingId))
            ->assertStatus(200);

        $this->assertDatabaseMissing('app_settings', ['id' => $settingId]);
    }
}
