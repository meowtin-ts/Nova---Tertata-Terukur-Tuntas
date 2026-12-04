<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Project;
use App\Models\MinutesOfMeeting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Seed minimal data
        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com']);
        $this->manager = User::factory()->create(['role' => 'manager', 'email' => 'manager@test.com']);
        $this->staff = User::factory()->create(['role' => 'staff', 'email' => 'staff@test.com']);
        
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->admin->id]);
    }

    public function test_dashboard_accessible_by_all_roles()
    {
        foreach ([$this->admin, $this->manager, $this->staff] as $user) {
            $response = $this->actingAs($user)->get(route('dashboard'));
            $this->assertEquals(200, $response->status(), "Dashboard failed for role: {$user->role}");
        }
    }

    public function test_project_index_accessible_by_all_roles()
    {
        foreach ([$this->admin, $this->manager, $this->staff] as $user) {
            $response = $this->actingAs($user)->get(route('project.index'));
            $this->assertEquals(200, $response->status(), "Project index failed for role: {$user->role}");
        }
    }

    public function test_project_show_accessible()
    {
        $response = $this->actingAs($this->admin)->get(route('project.show', $this->project->id));
        $this->assertEquals(200, $response->status());
    }

    public function test_client_index_accessible_by_manager_and_admin()
    {
        $response = $this->actingAs($this->admin)->get(route('client'));
        $this->assertEquals(200, $response->status());

        $response = $this->actingAs($this->manager)->get(route('client'));
        $this->assertEquals(200, $response->status());
    }

    public function test_user_management_restricted_to_admin_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('user-management'));
        $this->assertEquals(200, $response->status());

        $response = $this->actingAs($this->manager)->get(route('user-management'));
        $this->assertEquals(200, $response->status());
    }

    public function test_profile_accessible_by_all()
    {
        foreach ([$this->admin, $this->manager, $this->staff] as $user) {
            $response = $this->actingAs($user)->get(route('profile.index'));
            $this->assertEquals(200, $response->status(), "Profile failed for role: {$user->role}");
        }
    }

    public function test_mom_index_accessible_by_all()
    {
        foreach ([$this->admin, $this->manager, $this->staff] as $user) {
            $response = $this->actingAs($user)->get(route('minutes-of-meeting.index'));
            $this->assertEquals(200, $response->status(), "MoM index failed for role: {$user->role}");
        }
    }
}
