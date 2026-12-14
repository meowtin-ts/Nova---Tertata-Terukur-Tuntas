<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MusicPlaybackDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment() !== 'testing') {
            $this->fail('Tests must run in testing environment only.');
        }
    }

    public function test_deleted_song_is_removed_from_header_playlist_and_returns_404_with_no_cache(): void
    {
        Storage::fake('public');
        config(['filesystems.media_disk' => 'public']);

        $user = User::factory()->create(['role' => 'staff']);

        $file = UploadedFile::fake()->create('theme-song.mp3', 120, 'audio/mpeg');
        $uploadRes = $this->actingAs($user)->postJson(route('audio-tracks.store'), [
            'audio' => $file,
            'title' => 'Theme Song',
        ])->assertOk()->assertJsonPath('status', true);

        $trackId = $uploadRes->json('track.id');
        $filename = $uploadRes->json('track.filename');

        // File is served with no-cache headers so browser never serves stale deleted audio
        $audioRes = $this->actingAs($user)->get(route('audio.file', ['filename' => $filename]));
        $audioRes->assertOk();
        $cacheControl = (string) $audioRes->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);

        // Header contains the track URL before deletion
        $beforePage = $this->actingAs($user)->get(route('dashboard'));
        $beforePage->assertOk();
        $beforePage->assertSee($filename);

        // Delete the track, reload dashboard, verify it is gone and /audio returns 404
        $this->actingAs($user)->deleteJson(route('audio-tracks.destroy', $trackId))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('audio_tracks', ['id' => $trackId]);
        Storage::disk('public')->assertMissing('audio/' . $filename);

        $afterReload = $this->actingAs($user)->get(route('dashboard'));
        $afterReload->assertOk();
        $afterReload->assertDontSee($filename);

        $this->actingAs($user)->get(route('audio.file', ['filename' => $filename]))
            ->assertNotFound();
    }
}
