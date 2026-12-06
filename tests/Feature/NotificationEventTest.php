<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\MinutesOfMeeting;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationEventTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $manager;
    protected $staff;
    protected $client;
    protected $project;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com']);
        $this->manager = User::factory()->create(['role' => 'manager', 'email' => 'manager@test.com']);
        $this->staff = User::factory()->create(['role' => 'staff', 'email' => 'staff@test.com', 'manager_id' => $this->manager->id]);
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create(['client_id' => $this->client->id, 'created_by' => $this->admin->id]);
    }

    public function test_project_created_notifies_admin_and_manager()
    {
        Notification::truncate();
        
        NotificationService::notifyProjectCreated($this->project, $this->manager->id);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'project.created',
            'actor_id' => $this->manager->id,
        ]);
        
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->manager->id, // Creator shouldn't receive own notification
        ]);
    }

    public function test_project_updated_notifies_admin_and_manager()
    {
        Notification::truncate();
        
        NotificationService::notifyProjectUpdated($this->project, $this->admin->id);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->manager->id,
            'type' => 'project.updated',
            'actor_id' => $this->admin->id,
        ]);
    }

    public function test_task_assigned_notifies_assignee_only()
    {
        Notification::truncate();
        
        $task = ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->staff->id,
            'nama' => 'Test Task',
        ]);
        
        NotificationService::notifyTaskAssigned($task, $this->manager->id);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->staff->id,
            'type' => 'task.assigned',
            'actor_id' => $this->manager->id,
        ]);
        
        // Assigner shouldn't receive notification
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->manager->id,
            'type' => 'task.assigned',
        ]);
    }

    public function test_task_status_changed_notifies_admin_and_manager()
    {
        Notification::truncate();
        
        $task = ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->staff->id,
            'nama' => 'Test Task',
            'status' => 'completed',
        ]);
        
        NotificationService::notifyTaskStatusChanged($task, $this->staff->id);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'task.status_changed',
            'actor_id' => $this->staff->id,
        ]);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->manager->id,
            'type' => 'task.status_changed',
        ]);
    }

    public function test_mom_created_notifies_all_roles()
    {
        Notification::truncate();
        
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->manager->id,
        ]);
        
        NotificationService::notifyMomCreated($mom, $this->manager->id);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'mom.created',
        ]);
        
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->staff->id,
            'type' => 'mom.created',
        ]);
        
        // Creator shouldn't receive own notification
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->manager->id,
            'type' => 'mom.created',
        ]);
    }

    public function test_task_assigned_skips_if_no_assignee()
    {
        Notification::truncate();
        
        $task = new ProjectTask([
            'project_id' => $this->project->id,
            'user_id' => null,
            'nama' => 'Unassigned Task',
        ]);
        
        NotificationService::notifyTaskAssigned($task, $this->manager->id);
        
        $this->assertEquals(0, Notification::count());
    }

    public function test_task_assigned_skips_if_self_assigned()
    {
        Notification::truncate();
        
        $task = ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->manager->id,
            'nama' => 'Self-assigned Task',
        ]);
        
        NotificationService::notifyTaskAssigned($task, $this->manager->id);
        
        $this->assertEquals(0, Notification::count());
    }

    public function test_notifications_bell_and_browser_test_work_for_all_roles()
    {
        Notification::truncate();

        foreach ([$this->admin, $this->manager, $this->staff] as $roleUser) {
            // Top-right bell /unread endpoint + /notifications page work for every role
            $this->actingAs($roleUser)->get(route('notifications.index'))
                ->assertStatus(200)
                ->assertSee('Send Browser Notifications');

            $testRes = $this->actingAs($roleUser)->postJson(route('notifications.test-browser'));
            $testRes->assertStatus(200)
                ->assertJsonPath('status', true)
                ->assertJsonPath('unread_count', 1);

            $unreadRes = $this->actingAs($roleUser)->getJson(route('notifications.unread'));
            $unreadRes->assertStatus(200)
                ->assertJsonPath('unread_count', 1);

            $notifId = $unreadRes->json('notifications.0.id');
            $this->assertNotNull($notifId);

            $this->actingAs($roleUser)->putJson(route('notifications.read', $notifId))
                ->assertStatus(200)
                ->assertJsonPath('status', true)
                ->assertJsonPath('unread_count', 0);
        }

        // Staff cannot send role broadcast, Admin/Manager can
        $this->actingAs($this->staff)->postJson(route('notifications.send'), [
            'title' => 'Unauthorized Broadcast',
            'target_role' => 'all',
        ])->assertForbidden();

        $this->actingAs($this->admin)->postJson(route('notifications.send'), [
            'title' => 'Pengumuman Tim',
            'body' => 'Evaluasi mingguan pukul 15:00.',
            'target_role' => 'all',
            'include_self' => true,
        ])->assertStatus(200)
          ->assertJsonPath('status', true)
          ->assertJsonPath('sent_count', 3);

        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'title' => 'Pengumuman Tim']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->manager->id, 'title' => 'Pengumuman Tim']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->staff->id, 'title' => 'Pengumuman Tim']);
    }
}
