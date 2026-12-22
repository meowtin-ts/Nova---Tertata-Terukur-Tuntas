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

    protected $admin, $manager, $staff, $client, $project, $mom;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['role' => 'manager', 'email' => 'admin@test.com']);
        $this->manager = User::factory()->create(['role' => 'manager', 'email' => 'manager@test.com']);
        $this->staff = User::factory()->create(['role' => 'staff', 'email' => 'staff@test.com', 'manager_id' => $this->manager->id]);
        
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->admin->id]);
        $this->mom = MinutesOfMeeting::factory()->create(['project_id' => $this->project->id, 'created_by' => $this->admin->id]);
    }

    /** @test */
    public function dashboard_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('dashboard'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('dashboard'));
        $response->assertStatus(200);
    }

    /** @test */
    public function project_index_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('project.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('project.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('project.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function project_show_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('project.show', $this->project->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('project.show', $this->project->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('project.show', $this->project->id));
        $response->assertStatus(200);
    }

    /** @test */
    public function project_create_accessible_by_admin_and_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('project.create'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('project.create'));
        $response->assertStatus(200);
    }

    /** @test */
    public function project_edit_accessible_by_admin_and_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('project.edit', $this->project->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('project.edit', $this->project->id));
        $response->assertStatus(200);
    }

    /** @test */
    public function client_index_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('client'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('client'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('client'));
        $response->assertStatus(200);
    }

    /** @test */
    public function mom_index_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('minutes-of-meeting.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('minutes-of-meeting.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('minutes-of-meeting.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function mom_show_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('minutes-of-meeting.show', $this->mom->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('minutes-of-meeting.show', $this->mom->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('minutes-of-meeting.show', $this->mom->id));
        $response->assertStatus(200);
    }

    /** @test */
    public function mom_create_accessible_by_admin_and_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('minutes-of-meeting.create'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('minutes-of-meeting.create'));
        $response->assertStatus(200);
    }

    /** @test */
    public function mom_edit_accessible_by_admin_and_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('minutes-of-meeting.edit', $this->mom->id));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('minutes-of-meeting.edit', $this->mom->id));
        $response->assertStatus(200);
    }

    /** @test */
    public function manager_report_accessible_by_admin_and_manager()
    {
        $response = $this->actingAs($this->admin)->get(route('manager-report'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('manager-report'));
        $response->assertStatus(200);
    }

    /** @test */
    public function user_management_accessible_by_admin_only()
    {
        $response = $this->actingAs($this->admin)->get(route('user-management'));
        $response->assertStatus(200);
    }

    /** @test */
    public function user_show_accessible_by_admin()
    {
        $response = $this->actingAs($this->admin)->get(route('user-management.show', $this->manager->id));
        $response->assertRedirect(route('profile.show', $this->manager->id));

        $this->actingAs($this->admin)
            ->get(route('profile.show', $this->manager->id))
            ->assertStatus(200)
            ->assertSee($this->manager->name);
    }

    /** @test */
    public function profile_index_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('profile.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('profile.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('profile.index'));
        $response->assertStatus(200);
    }

    /** @test */
    public function profile_edit_accessible_by_all_roles()
    {
        $response = $this->actingAs($this->admin)->get(route('profile.edit'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->manager)->get(route('profile.edit'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->get(route('profile.edit'));
        $response->assertStatus(200);
    }

    /** @test */
    public function notifications_unread_returns_json()
    {
        $response = $this->actingAs($this->admin)->getJson(route('notifications.unread'));
        $response->assertStatus(200)
                 ->assertJsonStructure(['notifications', 'unread_count']);

        $response = $this->actingAs($this->manager)->getJson(route('notifications.unread'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->staff)->getJson(route('notifications.unread'));
        $response->assertStatus(200);
    }

    /** @test */
    public function project_datatable_returns_json()
    {
        $response = $this->actingAs($this->admin)->getJson(route('project.datatable'));
        $response->assertStatus(200)
                 ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
    }

    /** @test */
    public function mom_datatable_returns_json()
    {
        $response = $this->actingAs($this->admin)->getJson(route('minutes-of-meeting.datatable'));
        $response->assertStatus(200)
                 ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
    }

    /** @test */
    public function guest_redirected_to_login()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('project.index'));
        $response->assertRedirect(route('login'));
    }
}
