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
        
        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com']);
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
        $clientId = $this->client->id;
        
        $response = $this->actingAs($this->admin)->delete(route('client.destroy', $clientId));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('clients', ['id' => $clientId]);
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
}
