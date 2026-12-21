<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AudioTrackDirectUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'staff']);
        $this->otherUser = User::factory()->create(['role' => 'staff']);

        Storage::fake('supabase');
        config([
            'filesystems.media_disk' => 'supabase',
            'filesystems.disks.supabase.driver' => 's3',
            'filesystems.disks.supabase.key' => 'test-key',
            'filesystems.disks.supabase.secret' => 'test-secret',
            'filesystems.disks.supabase.bucket' => 'nova-media',
        ]);
    }

    private function makeToken(User $user, string $path, string $filename, array $overrides = []): string
    {
        $payload = array_merge([
            'user_id' => $user->id,
            'path' => $path,
            'filename' => $filename,
            'title' => 'Direct Song',
            'size' => 1024,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ], $overrides);

        return Crypt::encryptString(json_encode($payload));
    }

    public function test_prepare_upload_rejects_oversized_and_unsupported_files(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/audio-tracks/upload-url', [
            'filename' => 'song.mp3',
            'size' => MediaStorage::MAX_AUDIO_BYTES + 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['size']);

        $this->postJson('/api/v1/audio-tracks/upload-url', [
            'filename' => 'song.exe',
            'size' => 1024,
        ])->assertStatus(422)->assertJsonValidationErrors(['filename']);

        $this->postJson('/api/v1/audio-tracks/upload-url', [
            'filename' => 'folder/song.mp3',
            'size' => 1024,
        ])->assertStatus(422)->assertJsonValidationErrors(['filename']);
    }

    public function test_prepare_upload_falls_back_to_multipart_for_local_disk(): void
    {
        config(['filesystems.media_disk' => 'public']);
        Storage::fake('public');
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/audio-tracks/upload-url', [
            'filename' => 'song.mp3',
            'size' => 1024,
            'title' => 'Song',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.direct_upload', false);
    }

    public function test_finalize_creates_track_for_uploaded_object(): void
    {
        Sanctum::actingAs($this->user);
        Storage::disk('supabase')->put('audio/123_song.mp3', str_repeat('a', 1024));

        $token = $this->makeToken($this->user, 'audio/123_song.mp3', '123_song.mp3', [
            'title' => 'Direct Song',
        ]);

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => $token])
            ->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.title', 'Direct Song')
            ->assertJsonPath('data.filename', '123_song.mp3');

        $this->assertDatabaseHas('audio_tracks', [
            'uploaded_by' => $this->user->id,
            'path' => 'audio/123_song.mp3',
            'filename' => '123_song.mp3',
            'disk' => 'supabase',
            'title' => 'Direct Song',
        ]);
    }

    public function test_web_finalize_creates_track_for_owner(): void
    {
        Storage::disk('supabase')->put('audio/web_song.mp3', str_repeat('a', 512));
        $token = $this->makeToken($this->user, 'audio/web_song.mp3', 'web_song.mp3');

        $this->actingAs($this->user)
            ->postJson(route('audio-tracks.finalize'), ['token' => $token])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('track.filename', 'web_song.mp3');

        $this->assertDatabaseHas('audio_tracks', [
            'uploaded_by' => $this->user->id,
            'path' => 'audio/web_song.mp3',
        ]);
    }

    public function test_finalize_rejects_invalid_expired_or_foreign_tokens(): void
    {
        Sanctum::actingAs($this->user);
        Storage::disk('supabase')->put('audio/123_song.mp3', str_repeat('a', 1024));

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => 'invalid-token'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);

        $expired = $this->makeToken($this->user, 'audio/123_song.mp3', '123_song.mp3', [
            'expires_at' => now()->subMinute()->getTimestamp(),
        ]);

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => $expired])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);

        $foreign = $this->makeToken($this->otherUser, 'audio/123_song.mp3', '123_song.mp3');

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => $foreign])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);

        $this->assertDatabaseCount('audio_tracks', 0);
    }

    public function test_finalize_rejects_missing_object(): void
    {
        Sanctum::actingAs($this->user);
        $token = $this->makeToken($this->user, 'audio/missing.mp3', 'missing.mp3');

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => $token])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);

        $this->assertDatabaseCount('audio_tracks', 0);
    }

    public function test_finalize_rejects_and_removes_oversized_object(): void
    {
        Sanctum::actingAs($this->user);
        Storage::disk('supabase')->put('audio/big.mp3', str_repeat('a', MediaStorage::MAX_AUDIO_BYTES + 1));

        $token = $this->makeToken($this->user, 'audio/big.mp3', 'big.mp3');

        $this->postJson('/api/v1/audio-tracks/finalize', ['token' => $token])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['audio']);

        Storage::disk('supabase')->assertMissing('audio/big.mp3');
        $this->assertDatabaseCount('audio_tracks', 0);
    }
}
