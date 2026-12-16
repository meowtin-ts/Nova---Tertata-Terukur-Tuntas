<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CharacterizationFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('supabase');
        config(['filesystems.media_disk' => 'public']);
    }

    public function test_login_invalid_credentials_and_logout_flow(): void
    {
        $user = User::factory()->create([
            'email' => 'nova.user@example.com',
            'password' => Hash::make('secret1234'),
            'role' => 'staff',
        ]);

        $this->post('/login', [
            'email' => 'nova.user@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'NOVA.USER@EXAMPLE.COM',
            'password' => 'secret1234',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_register_creates_staff_account_without_photo(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Member',
            'email' => 'New.Member@Example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $response->assertRedirect('/login');

        $user = User::where('email', 'new.member@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('staff', $user->role);
        $this->assertNull($user->photo);
    }

    public function test_registered_user_can_login_and_open_dashboard(): void
    {
        $this->get('/register')->assertOk()->assertDontSee('Foto Profil (Opsional)');

        $this->post('/register', [
            'name' => 'Fresh Staff',
            'email' => 'fresh.staff@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ])->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'fresh.staff@example.com',
            'password' => 'password123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $this->followingRedirects()->get('/')->assertOk();
    }

    public function test_project_task_status_progress_and_document_lifecycle(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
            'progress' => 0,
        ]);

        $task1 = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $admin->id,
            'status' => 'planning',
        ]);
        $task2 = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $admin->id,
            'status' => 'running',
        ]);

        $this->actingAs($admin)
            ->putJson("/project-task/{$task1->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertSame('completed', $task1->fresh()->status);
        $this->assertSame('planning', $task1->fresh()->previous_status);

        $this->actingAs($admin)
            ->putJson("/project-progress/{$task1->id}")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertEquals(50, $project->fresh()->progress);

        Storage::disk('public')->put('documents/spec.pdf', 'pdf-bytes');
        $doc = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Spec',
            'file_path' => 'documents/spec.pdf',
        ]);

        $this->actingAs($admin)
            ->get(route('project.document.download', $doc->id))
            ->assertOk();

        $this->actingAs($admin)
            ->deleteJson(route('project.document.delete', $doc->id))
            ->assertOk()
            ->assertJson(['message' => 'File berhasil dihapus']);

        $this->assertDatabaseMissing('project_documents', ['id' => $doc->id]);

        $this->actingAs($admin)
            ->deleteJson(route('project.task.delete', $task2->id))
            ->assertOk()
            ->assertJson(['message' => 'Tugas berhasil dihapus']);

        $this->assertDatabaseMissing('project_tasks', ['id' => $task2->id]);
    }

    public function test_audio_track_update_reorder_and_listing(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        Storage::disk('public')->put('audio/track-a.mp3', 'audio-a');
        Storage::disk('public')->put('audio/track-b.mp3', 'audio-b');

        $t1 = AudioTrack::create([
            'uploaded_by' => $user->id,
            'title' => 'Track A',
            'filename' => 'track-a.mp3',
            'path' => 'audio/track-a.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $t2 = AudioTrack::create([
            'uploaded_by' => $user->id,
            'title' => 'Track B',
            'filename' => 'track-b.mp3',
            'path' => 'audio/track-b.mp3',
            'disk' => 'public',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->getJson(route('audio-tracks.index'))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'tracks');

        $this->actingAs($user)
            ->putJson(route('audio-tracks.update', $t1->id), ['title' => 'Renamed A'])
            ->assertOk()
            ->assertJsonPath('track.title', 'Renamed A');

        $this->actingAs($user)
            ->putJson(route('audio-tracks.update-order'), [
                'tracks' => [
                    ['id' => $t1->id, 'order' => 2],
                    ['id' => $t2->id, 'order' => 1],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertSame(2, $t1->fresh()->sort_order);
        $this->assertSame(1, $t2->fresh()->sort_order);
    }

    public function test_notifications_mark_all_as_read_and_manager_report_send(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager']);

        Notification::create(['user_id' => $admin->id, 'type' => 'info', 'title' => 'One']);
        Notification::create(['user_id' => $admin->id, 'type' => 'info', 'title' => 'Two']);

        $this->actingAs($admin)
            ->putJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('unread_count', 0);

        $this->assertSame(0, Notification::forUser($admin->id)->unread()->count());

        $this->actingAs($manager)
            ->postJson(route('manager-report.send'), [
                'admin_id' => (string) $admin->id,
                'note' => 'Weekly summary',
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('sent_count', 1);
    }

    public function test_profile_photo_banner_delete_and_settings_preferences_reset(): void
    {
        $user = User::factory()->create([
            'role' => 'staff',
            'photo' => 'photo_test.png',
            'banner' => 'banner_test.png',
        ]);
        UserSetting::create([
            'user_id' => $user->id,
            'language' => 'ja',
            'theme' => 'dark',
            'dnd_enabled' => true,
        ]);

        $this->actingAs($user)
            ->deleteJson(route('profile.photo.delete'))
            ->assertOk()
            ->assertJsonPath('status', true);
        $this->assertNull($user->fresh()->photo);

        $this->actingAs($user)
            ->deleteJson(route('profile.banner.delete'))
            ->assertOk()
            ->assertJsonPath('status', true);
        $this->assertNull($user->fresh()->banner);

        $this->actingAs($user)
            ->deleteJson(route('settings.preferences.reset'))
            ->assertOk()
            ->assertJsonPath('status', true);
    }

    public function test_mom_file_serving_and_pdf_generation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $admin->id]);
        Storage::disk('public')->put('minutes-of-meeting/notes.pdf', '%PDF-1.4 test');

        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'attachments' => ['minutes-of-meeting/notes.pdf'],
        ]);

        $this->actingAs($admin)
            ->get(route('minutes-of-meeting.file', ['filename' => 'notes.pdf']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('mom.pdf', $mom->id))
            ->assertOk();
    }
}
