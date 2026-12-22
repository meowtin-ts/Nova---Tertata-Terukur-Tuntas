<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiMinutesOfMeetingFileTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected User $otherStaff;

    protected Project $project;

    protected MinutesOfMeeting $mom;

    protected string $attachment = '1700000000_notulen.pdf';

    protected string $disk;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('supabase');

        $this->disk = MediaStorage::diskName();

        $this->admin = User::factory()->create(['role' => 'manager']);
        $this->manager = User::factory()->create(['role' => 'manager']);
        $this->staff = User::factory()->create(['role' => 'staff', 'manager_id' => $this->manager->id]);

        $otherManager = User::factory()->create(['role' => 'manager']);
        $this->otherStaff = User::factory()->create(['role' => 'staff', 'manager_id' => $otherManager->id]);

        $client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
        ]);
        ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->staff->id,
        ]);

        Storage::disk($this->disk)->put('minutes-of-meeting/' . $this->attachment, 'isi lampiran');

        $this->mom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->manager->id,
            'topic' => 'Rapat Mingguan',
            'attachments' => ['minutes-of-meeting/' . $this->attachment],
        ]);
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/pdf")->assertStatus(401);
        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/{$this->attachment}")->assertStatus(401);
        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/{$this->attachment}/url")->assertStatus(401);
    }

    public function test_assigned_staff_can_download_mom_pdf(): void
    {
        Sanctum::actingAs($this->staff);

        $response = $this->get("/api/v1/minutes-of-meeting/{$this->mom->id}/pdf", ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'Surat_Konfirmasi_MoM_' . $this->mom->id . '.pdf',
            (string) $response->headers->get('Content-Disposition')
        );
    }

    public function test_staff_outside_scope_gets_404_on_pdf(): void
    {
        Sanctum::actingAs($this->otherStaff);

        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/pdf")->assertStatus(404);
    }

    public function test_pdf_returns_404_for_missing_mom(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/minutes-of-meeting/999999/pdf')->assertStatus(404);
    }

    public function test_user_can_download_registered_attachment(): void
    {
        Sanctum::actingAs($this->staff);

        $response = $this->get(
            "/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/{$this->attachment}",
            ['Accept' => 'application/json']
        );

        $response->assertStatus(200);
        $this->assertStringContainsString('isi lampiran', $response->streamedContent());
    }

    public function test_attachment_not_registered_in_mom_is_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/lain.pdf")
            ->assertStatus(404);
    }

    public function test_attachment_path_traversal_is_rejected(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/..%2Fproject.json")
            ->assertStatus(404);
    }

    public function test_attachment_of_other_mom_cannot_be_downloaded_via_wrong_mom(): void
    {
        $otherMom = MinutesOfMeeting::factory()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->manager->id,
            'attachments' => ['minutes-of-meeting/1700000000_lain.pdf'],
        ]);

        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/minutes-of-meeting/{$otherMom->id}/attachments/{$this->attachment}")
            ->assertStatus(404);
    }

    public function test_attachment_404_when_physical_file_missing(): void
    {
        Storage::disk($this->disk)->delete('minutes-of-meeting/' . $this->attachment);

        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/{$this->attachment}")
            ->assertStatus(404);
    }

    public function test_attachment_url_returns_signed_temporary_url(): void
    {
        Sanctum::actingAs($this->staff);

        $response = $this->getJson(
            "/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/{$this->attachment}/url"
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['url', 'expires_at']]);

        $signedUrl = $response->json('data.url');
        $this->assertStringContainsString('signature=', $signedUrl);

        $file = $this->get($signedUrl, ['Accept' => 'application/json']);
        $file->assertStatus(200);
        $this->assertStringContainsString('isi lampiran', $file->streamedContent());
    }

    public function test_attachment_url_404_for_unregistered_file(): void
    {
        Sanctum::actingAs($this->staff);

        $this->getJson("/api/v1/minutes-of-meeting/{$this->mom->id}/attachments/tidak-ada.pdf/url")
            ->assertStatus(404);
    }

    public function test_signed_attachment_without_signature_is_rejected(): void
    {
        $this->getJson("/api/v1/media/mom-attachments/{$this->mom->id}/{$this->attachment}")
            ->assertStatus(403);
    }

    public function test_expired_signed_attachment_url_is_rejected(): void
    {
        $expired = URL::temporarySignedRoute(
            'api.mom-attachments.file',
            now()->subMinute(),
            ['id' => $this->mom->id, 'filename' => $this->attachment]
        );

        $this->getJson($expired)->assertStatus(403);
    }

    public function test_web_pdf_endpoint_still_works(): void
    {
        $this->actingAs($this->admin)
            ->get(route('mom.pdf', $this->mom->id))
            ->assertStatus(200);
    }
}
