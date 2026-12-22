<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationDropdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment() !== 'testing') {
            $this->fail('Tests must run in testing environment only.');
        }
    }

    public function test_header_dropdown_omits_view_all_notifications_button(): void
    {
        $user = User::factory()->create(['role' => 'manager']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Lihat Semua Notifikasi');
        $response->assertDontSee('novaOpenNotificationModal');
    }

    public function test_notifications_resolve_server_side_routes_and_handle_deleted_targets(): void
    {
        $user = User::factory()->create(['role' => 'manager']);
        $actor = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $actor->id]);
        $mom = MinutesOfMeeting::factory()->create(['project_id' => $project->id, 'created_by' => $actor->id]);
        $task = ProjectTask::factory()->create(['project_id' => $project->id, 'user_id' => $user->id]);
        $doc = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Spec PDF',
            'file_path' => 'documents/spec.pdf',
        ]);

        $projectNotif = Notification::create([
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'type' => 'project.created',
            'title' => 'Project',
            'url' => '/hardcoded/stale/path',
            'notifiable_type' => Project::class,
            'notifiable_id' => $project->id,
        ]);

        $momNotif = Notification::create([
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'type' => 'mom.created',
            'title' => 'MoM',
            'notifiable_type' => MinutesOfMeeting::class,
            'notifiable_id' => $mom->id,
        ]);

        $taskNotif = Notification::create([
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'type' => 'task.assigned',
            'title' => 'Task',
            'notifiable_type' => ProjectTask::class,
            'notifiable_id' => $task->id,
        ]);

        $docNotif = Notification::create([
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'type' => 'document.uploaded',
            'title' => 'Doc',
            'notifiable_type' => ProjectDocument::class,
            'notifiable_id' => $doc->id,
        ]);

        $legacyNotif = Notification::create([
            'user_id' => $user->id,
            'actor_id' => null,
            'type' => 'legacy.notice',
            'title' => 'Old Info Notice',
            'url' => null,
            'notifiable_type' => null,
            'notifiable_id' => null,
        ]);

        $unread = $this->actingAs($user)->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 5);

        $items = collect($unread->json('notifications'))->keyBy('id');

        $this->assertSame(route('project.show', $project->id), $items[$projectNotif->id]['url']);
        $this->assertTrue($items[$projectNotif->id]['target_available']);

        $this->assertSame(route('minutes-of-meeting.show', $mom->id), $items[$momNotif->id]['url']);
        $this->assertSame(route('project.show', $project->id), $items[$taskNotif->id]['url']);
        $this->assertSame(route('project.document.download', $doc->id), $items[$docNotif->id]['url']);

        // Legacy notification without target displays cleanly
        $this->assertNull($items[$legacyNotif->id]['url']);
        $this->assertFalse($items[$legacyNotif->id]['has_target']);

        // Mark legacy notification as read without error
        $this->actingAs($user)->putJson(route('notifications.read', $legacyNotif->id))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('has_target', false)
            ->assertJsonPath('unread_count', 4);

        // Delete MoM target, then mark MoM notification as read -> reports unavailable instead of 404
        $mom->delete();

        $this->actingAs($user)->putJson(route('notifications.read', $momNotif->id))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('has_target', true)
            ->assertJsonPath('target_available', false)
            ->assertJsonPath('url', null)
            ->assertJsonPath('unread_count', 3);
    }

    public function test_user_can_delete_own_notification_only_and_badge_count_updates(): void
    {
        $owner = User::factory()->create(['role' => 'staff']);
        $other = User::factory()->create(['role' => 'manager']);

        $n1 = Notification::create([
            'user_id' => $owner->id,
            'type' => 'info',
            'title' => 'Unread 1',
        ]);
        $n2 = Notification::create([
            'user_id' => $owner->id,
            'type' => 'info',
            'title' => 'Unread 2',
        ]);

        // Another user (even admin) cannot delete or read someone else's notification (policy)
        $this->actingAs($other)->deleteJson(route('notifications.destroy', $n1->id))
            ->assertForbidden();
        $this->actingAs($other)->putJson(route('notifications.read', $n1->id))
            ->assertForbidden();

        $this->assertDatabaseHas('notifications', ['id' => $n1->id]);

        // Owner deletes own unread notification -> unread_count decreases from 2 to 1
        $this->actingAs($owner)->deleteJson(route('notifications.destroy', $n1->id))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('unread_count', 1);

        $this->assertDatabaseMissing('notifications', ['id' => $n1->id]);
        $this->assertDatabaseHas('notifications', ['id' => $n2->id]);
    }
}
