<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAudioStreamTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected AudioTrack $track;

    protected string $content = '0123456789ABCDEFGHIJ';

    private function binaryContent($response): string
    {
        ob_start();
        $response->baseResponse->sendContent();

        return (string) ob_get_clean();
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->user = User::factory()->create(['role' => 'staff']);
        $this->otherUser = User::factory()->create(['role' => 'staff']);

        Storage::disk('public')->put('audio/song.mp3', $this->content);

        $this->track = AudioTrack::create([
            'title' => 'Song',
            'filename' => 'song.mp3',
            'path' => 'audio/song.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $this->user->id,
        ]);
    }

    public function test_stream_requires_authentication(): void
    {
        $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream")->assertStatus(401);
        $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream-url")->assertStatus(401);
    }

    public function test_owner_can_stream_audio_with_audio_headers(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->get("/api/v1/audio-tracks/{$this->track->id}/stream");

        $response->assertStatus(200);
        $this->assertSame('audio/mpeg', $response->headers->get('Content-Type'));
        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));
        $this->assertSame($this->content, $this->binaryContent($response));
    }

    public function test_stream_supports_range_requests_for_seeking(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->get("/api/v1/audio-tracks/{$this->track->id}/stream", [
            'Range' => 'bytes=0-3',
        ]);

        $response->assertStatus(206);
        $this->assertSame('bytes 0-3/20', $response->headers->get('Content-Range'));
        $this->assertSame('4', $response->headers->get('Content-Length'));
        $this->assertSame('0123', $this->binaryContent($response));

        $tail = $this->get("/api/v1/audio-tracks/{$this->track->id}/stream", [
            'Range' => 'bytes=10-',
        ]);

        $tail->assertStatus(206);
        $this->assertSame('bytes 10-19/20', $tail->headers->get('Content-Range'));
        $this->assertSame('ABCDEFGHIJ', $this->binaryContent($tail));
    }

    public function test_stream_returns_404_for_other_users_track(): void
    {
        Sanctum::actingAs($this->otherUser);

        $this->get("/api/v1/audio-tracks/{$this->track->id}/stream")
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_stream_returns_404_for_missing_track(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/audio-tracks/999999/stream')->assertStatus(404);
    }

    public function test_stream_returns_404_when_physical_file_missing(): void
    {
        Storage::disk('public')->delete('audio/song.mp3');
        Sanctum::actingAs($this->user);

        $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream")
            ->assertStatus(404)
            ->assertJsonPath('message', 'File lagu tidak ditemukan.');
    }

    public function test_stream_url_returns_signed_url_that_works_without_bearer(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream-url");

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['url', 'expires_at']]);

        $url = $response->json('data.url');
        $this->assertStringContainsString('signature=', $url);

        // Panggil URL bertanda tangan tanpa header Authorization sama sekali.
        $signed = $this->get($url);
        $signed->assertStatus(200);
        $this->assertSame($this->content, $this->binaryContent($signed));

        // Range juga harus jalan lewat signed URL.
        $ranged = $this->get($url, ['Range' => 'bytes=0-4']);
        $ranged->assertStatus(206);
        $this->assertSame('01234', $this->binaryContent($ranged));
    }

    public function test_stream_url_rejects_tampered_or_missing_signature(): void
    {
        Sanctum::actingAs($this->user);

        $url = $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream-url")->json('data.url');
        $tampered = preg_replace('/signature=[^&]+/', 'signature=invalid', $url);

        $this->get($tampered)->assertStatus(403);
        $this->get("/api/v1/media/audio-tracks/{$this->track->id}/stream")->assertStatus(403);
    }

    public function test_stream_url_returns_404_for_other_users_track(): void
    {
        Sanctum::actingAs($this->otherUser);

        $this->getJson("/api/v1/audio-tracks/{$this->track->id}/stream-url")->assertStatus(404);
    }

    public function test_track_list_exposes_stream_url_field(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/audio-tracks')
            ->assertStatus(200)
            ->assertJsonPath('data.0.stream_url', url('/api/v1/audio-tracks/' . $this->track->id . '/stream'))
            ->assertJsonPath('data.0.url', url('/audio/song.mp3'));
    }

    public function test_web_audio_route_still_serves_file(): void
    {
        $this->actingAs($this->user)
            ->get('/audio/song.mp3')
            ->assertStatus(200)
            ->assertHeader('Accept-Ranges', 'bytes');
    }
}
