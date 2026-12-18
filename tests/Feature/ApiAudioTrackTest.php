<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAudioTrackTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'staff']);
        $this->otherUser = User::factory()->create(['role' => 'staff']);
    }

    public function test_index_requires_authentication(): void
    {
        $this->getJson('/api/v1/audio-tracks')->assertStatus(401);
    }

    public function test_user_can_list_only_own_audio_tracks(): void
    {
        AudioTrack::create([
            'title' => 'My Song',
            'filename' => 'my_song.mp3',
            'path' => 'audio/my_song.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->user->id,
        ]);

        AudioTrack::create([
            'title' => 'Other Song',
            'filename' => 'other_song.mp3',
            'path' => 'audio/other_song.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->otherUser->id,
        ]);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/audio-tracks');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'My Song');
    }

    public function test_user_can_upload_audio_track_and_fallback_title(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->user);

        $file = UploadedFile::fake()->create('lofi_chill.mp3', 200, 'audio/mpeg');

        $response = $this->postJson('/api/v1/audio-tracks', [
            'audio' => $file,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.title', 'lofi_chill')
            ->assertJsonPath('data.sort_order', 1);

        $this->assertDatabaseHas('audio_tracks', [
            'title' => 'lofi_chill',
            'uploaded_by' => $this->user->id,
        ]);
    }

    public function test_store_validates_audio_file(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/audio-tracks', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);
    }

    public function test_user_can_update_and_reorder_own_tracks(): void
    {
        $t1 = AudioTrack::create([
            'title' => 'Track 1',
            'filename' => 't1.mp3',
            'path' => 'audio/t1.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->user->id,
        ]);

        $t2 = AudioTrack::create([
            'title' => 'Track 2',
            'filename' => 't2.mp3',
            'path' => 'audio/t2.mp3',
            'disk' => 'public',
            'sort_order' => 2,
            'is_active' => true,
            'uploaded_by' => $this->user->id,
        ]);

        Sanctum::actingAs($this->user);

        $this->putJson("/api/v1/audio-tracks/{$t1->id}", [
            'title' => 'Track 1 Updated',
            'is_active' => false,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.title', 'Track 1 Updated')
            ->assertJsonPath('data.is_active', false);

        $this->putJson('/api/v1/audio-tracks/order', [
            'tracks' => [
                ['id' => $t1->id, 'order' => 2],
                ['id' => $t2->id, 'order' => 1],
            ],
        ])->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('audio_tracks', ['id' => $t1->id, 'sort_order' => 2]);
        $this->assertDatabaseHas('audio_tracks', ['id' => $t2->id, 'sort_order' => 1]);
    }

    public function test_user_cannot_update_or_delete_other_users_track(): void
    {
        $otherTrack = AudioTrack::create([
            'title' => 'Other',
            'filename' => 'other.mp3',
            'path' => 'audio/other.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->otherUser->id,
        ]);

        Sanctum::actingAs($this->user);

        $this->putJson("/api/v1/audio-tracks/{$otherTrack->id}", ['title' => 'Hack'])
            ->assertStatus(404);

        $this->deleteJson("/api/v1/audio-tracks/{$otherTrack->id}")
            ->assertStatus(404);
    }

    public function test_user_can_delete_own_track(): void
    {
        $track = AudioTrack::create([
            'title' => 'Delete Me',
            'filename' => 'del.mp3',
            'path' => 'audio/del.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->user->id,
        ]);

        Sanctum::actingAs($this->user);

        $this->deleteJson("/api/v1/audio-tracks/{$track->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('audio_tracks', ['id' => $track->id]);
    }
}
