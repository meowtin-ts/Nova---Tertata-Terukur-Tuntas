<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'manager']);
        $this->other = User::factory()->create(['role' => 'manager']);
    }

    private function makeNotification(array $overrides = []): Notification
    {
        return Notification::create(array_merge([
            'user_id' => $this->owner->id,
            'type' => 'info',
            'title' => 'Notifikasi',
            'body' => 'Isi notifikasi',
            'url' => null,
        ], $overrides));
    }

    public function test_notifications_require_authentication(): void
    {
        $this->getJson('/api/v1/notifications')->assertStatus(401);
    }

    public function test_index_returns_notifications_with_envelope(): void
    {
        $this->makeNotification(['title' => 'Pertama']);
        $this->makeNotification(['title' => 'Kedua', 'read_at' => now()]);

        Sanctum::actingAs($this->owner);

        $response = $this->getJson('/api/v1/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'notifications' => [['id', 'type', 'title', 'body', 'url', 'has_target', 'target_available', 'read_at', 'created_at', 'actor']],
                    'unread_count',
                ],
            ]);

        $this->assertCount(2, $response->json('data.notifications'));
    }

    public function test_index_prioritises_unread_then_latest(): void
    {
        $read = $this->makeNotification(['title' => 'Sudah Dibaca', 'read_at' => now()]);
        $unread = $this->makeNotification(['title' => 'Belum Dibaca']);

        Sanctum::actingAs($this->owner);

        $titles = collect($this->getJson('/api/v1/notifications')->json('data.notifications'))
            ->pluck('title')
            ->all();

        $this->assertSame(['Belum Dibaca', 'Sudah Dibaca'], $titles);
    }

    public function test_index_supports_only_unread_and_limit(): void
    {
        $this->makeNotification(['read_at' => now()]);
        $this->makeNotification();

        Sanctum::actingAs($this->owner);

        $onlyUnread = $this->getJson('/api/v1/notifications?only_unread=1');
        $onlyUnread->assertStatus(200);
        $this->assertCount(1, $onlyUnread->json('data.notifications'));

        $limited = $this->getJson('/api/v1/notifications?limit=1');
        $this->assertCount(1, $limited->json('data.notifications'));

        // Limit dijepit 1..50
        $tooBig = $this->getJson('/api/v1/notifications?limit=999');
        $tooBig->assertStatus(200);
        $this->assertCount(2, $tooBig->json('data.notifications'));
    }

    public function test_index_does_not_show_other_users_notifications(): void
    {
        $this->makeNotification(['title' => 'Punya Owner']);
        Notification::create([
            'user_id' => $this->other->id,
            'type' => 'info',
            'title' => 'Punya Orang Lain',
        ]);

        Sanctum::actingAs($this->owner);

        $response = $this->getJson('/api/v1/notifications');
        $this->assertSame(1, $response->json('data.unread_count'));
        $this->assertSame('Punya Owner', $response->json('data.notifications.0.title'));
    }

    public function test_index_resolves_target_url_like_web(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->owner->id]);
        $mom = MinutesOfMeeting::factory()->create(['project_id' => $project->id, 'created_by' => $this->owner->id]);

        $projectNotif = $this->makeNotification([
            'notifiable_type' => Project::class,
            'notifiable_id' => $project->id,
            'url' => '/stale/path',
        ]);
        $momNotif = $this->makeNotification([
            'notifiable_type' => MinutesOfMeeting::class,
            'notifiable_id' => $mom->id,
            'url' => '/stale/path',
        ]);

        Sanctum::actingAs($this->owner);

        $items = collect($this->getJson('/api/v1/notifications')->json('data.notifications'))->keyBy('id');

        $this->assertSame(route('project.show', $project->id), $items[$projectNotif->id]['url']);
        $this->assertTrue($items[$projectNotif->id]['target_available']);
        $this->assertSame(route('minutes-of-meeting.show', $mom->id), $items[$momNotif->id]['url']);
    }

    public function test_target_unavailable_after_deletion_is_reported_not_404(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $this->owner->id]);
        $mom = MinutesOfMeeting::factory()->create(['project_id' => $project->id, 'created_by' => $this->owner->id]);

        $notif = $this->makeNotification([
            'notifiable_type' => MinutesOfMeeting::class,
            'notifiable_id' => $mom->id,
        ]);

        $mom->delete();

        Sanctum::actingAs($this->owner);

        $this->putJson("/api/v1/notifications/{$notif->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.has_target', true)
            ->assertJsonPath('data.target_available', false)
            ->assertJsonPath('data.url', null);
    }

    public function test_mark_as_read_updates_state_and_count(): void
    {
        $notif = $this->makeNotification();

        Sanctum::actingAs($this->owner);

        $this->putJson("/api/v1/notifications/{$notif->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_mark_as_read_is_idempotent(): void
    {
        $notif = $this->makeNotification();

        Sanctum::actingAs($this->owner);

        $this->putJson("/api/v1/notifications/{$notif->id}/read")->assertStatus(200);
        $firstRead = $notif->fresh()->read_at;

        $this->putJson("/api/v1/notifications/{$notif->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertEquals($firstRead, $notif->fresh()->read_at);
    }

    public function test_mark_as_read_is_forbidden_for_other_user(): void
    {
        $notif = $this->makeNotification();

        Sanctum::actingAs($this->other);

        $this->putJson("/api/v1/notifications/{$notif->id}/read")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertNull($notif->fresh()->read_at);
    }

    public function test_mark_all_as_read_only_affects_own_notifications(): void
    {
        $this->makeNotification();
        $this->makeNotification();
        $othersNotif = Notification::create([
            'user_id' => $this->other->id,
            'type' => 'info',
            'title' => 'Milik Lain',
        ]);

        Sanctum::actingAs($this->owner);

        $this->putJson('/api/v1/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.marked', 2)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertSame(0, Notification::forUser($this->owner->id)->unread()->count());
        $this->assertNotNull($othersNotif->fresh());
        $this->assertNull($othersNotif->fresh()->read_at);
    }

    public function test_read_all_route_is_not_captured_by_id_route(): void
    {
        $this->makeNotification();

        Sanctum::actingAs($this->owner);

        $this->putJson('/api/v1/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_destroy_removes_own_notification(): void
    {
        $notif = $this->makeNotification();

        Sanctum::actingAs($this->owner);

        $this->deleteJson("/api/v1/notifications/{$notif->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertDatabaseMissing('notifications', ['id' => $notif->id]);
    }

    public function test_destroy_is_forbidden_for_other_user(): void
    {
        $notif = $this->makeNotification();

        Sanctum::actingAs($this->other);

        $this->deleteJson("/api/v1/notifications/{$notif->id}")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('notifications', ['id' => $notif->id]);
    }

    public function test_unknown_notification_returns_404(): void
    {
        Sanctum::actingAs($this->owner);

        $this->putJson('/api/v1/notifications/999999/read')->assertStatus(404);
        $this->deleteJson('/api/v1/notifications/999999')->assertStatus(404);
    }

    public function test_web_endpoints_keep_their_original_contract(): void
    {
        $this->makeNotification(['title' => 'Web Notif']);

        $this->actingAs($this->owner)->getJson(route('notifications.unread'))
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonStructure(['notifications', 'unread_count'])
            ->assertJsonMissingPath('status');

        $id = Notification::firstOrFail()->id;

        $this->actingAs($this->owner)->putJson(route('notifications.read', $id))
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($this->owner)->putJson(route('notifications.read-all'))
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    public function test_web_and_api_return_identical_item_shape(): void
    {
        $this->makeNotification(['title' => 'Sama']);

        $web = $this->actingAs($this->owner)->getJson(route('notifications.unread'))->assertStatus(200);
        Sanctum::actingAs($this->owner);
        $api = $this->getJson('/api/v1/notifications')->assertStatus(200);

        $this->assertSame(
            array_keys($web->json('notifications.0')),
            array_keys($api->json('data.notifications.0'))
        );
        $this->assertSame(
            $web->json('notifications.0.title'),
            $api->json('data.notifications.0.title')
        );
        $this->assertSame($web->json('unread_count'), $api->json('data.unread_count'));
    }
}
