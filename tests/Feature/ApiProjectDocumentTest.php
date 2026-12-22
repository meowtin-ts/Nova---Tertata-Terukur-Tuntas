<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiProjectDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected User $otherStaff;

    protected Client $client;

    protected Project $project;

    protected ProjectDocument $document;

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

        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
        ]);
        ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $this->staff->id,
        ]);

        Storage::disk($this->disk)->put('documents/kontrak.pdf', '%PDF-1.4 isi kontrak');

        $this->document = ProjectDocument::create([
            'project_id' => $this->project->id,
            'name' => 'Kontrak Kerja',
            'file_path' => 'documents/kontrak.pdf',
        ]);
    }

    private function url(string $suffix = ''): string
    {
        return "/api/v1/projects/{$this->project->id}/documents/{$this->document->id}{$suffix}";
    }

    public function test_download_requires_authentication(): void
    {
        $this->getJson($this->url('/download'))->assertStatus(401);
        $this->getJson($this->url('/download-url'))->assertStatus(401);
        $this->deleteJson($this->url())->assertStatus(401);
    }

    public function test_assigned_staff_can_download_document(): void
    {
        Sanctum::actingAs($this->staff);

        $response = $this->get($this->url('/download'), ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $this->assertStringContainsString('%PDF-1.4 isi kontrak', $response->streamedContent());
    }

    public function test_admin_can_download_document(): void
    {
        Sanctum::actingAs($this->admin);

        $this->get($this->url('/download'), ['Accept' => 'application/json'])->assertStatus(200);
    }

    public function test_staff_outside_project_scope_gets_404_on_download(): void
    {
        Sanctum::actingAs($this->otherStaff);

        $this->getJson($this->url('/download'))->assertStatus(404);
        $this->getJson($this->url('/download-url'))->assertStatus(404);
    }

    public function test_download_returns_404_when_document_missing(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/projects/{$this->project->id}/documents/999999/download")
            ->assertStatus(404);
    }

    public function test_download_returns_404_when_document_belongs_to_other_project(): void
    {
        $otherProject = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
        ]);

        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/projects/{$otherProject->id}/documents/{$this->document->id}/download")
            ->assertStatus(404);
    }

    public function test_download_returns_404_when_physical_file_missing(): void
    {
        Storage::disk($this->disk)->delete('documents/kontrak.pdf');

        Sanctum::actingAs($this->admin);

        $this->getJson($this->url('/download'))
            ->assertStatus(404)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'File fisik tidak ditemukan.');
    }

    public function test_download_url_returns_signed_temporary_url(): void
    {
        Sanctum::actingAs($this->staff);

        $response = $this->getJson($this->url('/download-url'));

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['url', 'expires_at']]);

        $signedUrl = $response->json('data.url');
        $this->assertStringContainsString('signature=', $signedUrl);
        $this->assertStringContainsString('expires=', $signedUrl);

        // Signed URL bisa dibuka tanpa header Authorization.
        $file = $this->get($signedUrl, ['Accept' => 'application/json']);
        $file->assertStatus(200);
        $this->assertStringContainsString('%PDF-1.4 isi kontrak', $file->streamedContent());
    }

    public function test_signed_url_without_signature_is_rejected(): void
    {
        $this->getJson("/api/v1/media/project-documents/{$this->document->id}")
            ->assertStatus(403);
    }

    public function test_expired_signed_url_is_rejected(): void
    {
        $expiredUrl = URL::temporarySignedRoute(
            'api.project-documents.file',
            now()->subMinute(),
            ['document' => $this->document->id]
        );

        $this->getJson($expiredUrl)->assertStatus(403);
    }

    public function test_staff_cannot_delete_document(): void
    {
        Sanctum::actingAs($this->staff);

        $this->deleteJson($this->url())
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('project_documents', ['id' => $this->document->id]);
    }

    public function test_admin_can_delete_document_permanently_and_file_is_removed(): void
    {
        Sanctum::actingAs($this->admin);

        $this->deleteJson($this->url())
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Dokumen berhasil dihapus.');

        $this->assertDatabaseMissing('project_documents', ['id' => $this->document->id]);
        Storage::disk($this->disk)->assertMissing('documents/kontrak.pdf');
    }

    public function test_delete_returns_404_when_document_not_found(): void
    {
        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/projects/{$this->project->id}/documents/999999")
            ->assertStatus(404);
    }

    public function test_delete_returns_404_when_document_belongs_to_other_project(): void
    {
        $otherProject = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
        ]);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/v1/projects/{$otherProject->id}/documents/{$this->document->id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('project_documents', ['id' => $this->document->id]);
    }
}
