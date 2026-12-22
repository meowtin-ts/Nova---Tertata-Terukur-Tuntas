<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Services\StorageCleanupService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class StorageCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment() !== 'testing' || config('database.default') !== 'sqlite') {
            $this->fail('Storage cleanup tests must run only in testing environment on isolated SQLite DB.');
        }

        Storage::fake('supabase');
        Storage::fake('public');

        config([
            'filesystems.media_disk' => 'supabase',
            'filesystems.disks.supabase.key' => 'test-supabase-access-key-9999',
            'filesystems.disks.supabase.secret' => 'test-supabase-secret-token-9999',
            'filesystems.disks.supabase.bucket' => 'nova-media-test',
            'filesystems.disks.supabase.endpoint' => 'http://localhost.invalid/storage/v1/s3',
            'filesystems.disks.supabase.url' => 'http://localhost.invalid/storage/v1/object/public/nova-media-test',
        ]);
    }

    public function test_replace_file_deletes_old_files_across_models_after_commit(): void
    {
        $admin = User::factory()->create([
            'role' => 'manager',
            'photo' => 'users/old-avatar.png',
            'banner' => 'banners/old-banner.gif',
        ]);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
        ]);
        $doc = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Kontrak Awal',
            'file_path' => 'documents/old-contract.pdf',
        ]);
        $track = AudioTrack::create([
            'title' => 'Lagu Lama',
            'filename' => 'old-song.mp3',
            'path' => 'audio/old-song.mp3',
            'disk' => 'supabase',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $admin->id,
        ]);
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'attachments' => ['keep.pdf', 'old-mom.pdf'],
        ]);

        Storage::disk('supabase')->put('users/old-avatar.png', 'old');
        Storage::disk('supabase')->put('banners/old-banner.gif', 'old');
        Storage::disk('supabase')->put('documents/old-contract.pdf', 'old');
        Storage::disk('supabase')->put('audio/old-song.mp3', 'old');
        Storage::disk('supabase')->put('minutes-of-meeting/keep.pdf', 'keep');
        Storage::disk('supabase')->put('minutes-of-meeting/old-mom.pdf', 'old');

        // 1. Replace user photo & banner via ProfileController
        $this->actingAs($admin)->put(route('profile.update'), [
            'name' => $admin->name,
            'email' => $admin->email,
            'photo' => UploadedFile::fake()->image('new-avatar.png'),
            'banner' => UploadedFile::fake()->image('new-banner.gif'),
        ])->assertRedirect(route('profile.index'));

        $admin->refresh();
        Storage::disk('supabase')->assertMissing('users/old-avatar.png');
        Storage::disk('supabase')->assertMissing('banners/old-banner.gif');
        Storage::disk('supabase')->assertExists('users/' . $admin->photo);
        Storage::disk('supabase')->assertExists('banners/' . $admin->banner);

        // 2. Replace project document via ProjectController::update
        $this->actingAs($admin)->put(route('project.update', $project->id), [
            'project_name' => $project->project_name,
            'client_id' => $client->id,
            'client_document' => [
                [
                    'id' => $doc->id,
                    'document_name' => 'Kontrak Baru',
                    'project_file' => UploadedFile::fake()->create('new-contract.pdf', 50, 'application/pdf'),
                ],
            ],
        ])->assertRedirect(route('project.index'));

        $doc->refresh();
        Storage::disk('supabase')->assertMissing('documents/old-contract.pdf');
        Storage::disk('supabase')->assertExists($doc->file_path);

        // 3. Replace audio track path
        Storage::disk('supabase')->put('audio/new-song.mp3', 'new');
        $track->update([
            'filename' => 'new-song.mp3',
            'path' => 'audio/new-song.mp3',
        ]);
        Storage::disk('supabase')->assertMissing('audio/old-song.mp3');
        Storage::disk('supabase')->assertExists('audio/new-song.mp3');

        // 4. Replace MoM attachments: keep 'keep.pdf', drop 'old-mom.pdf', add 'new-mom.pdf'
        Storage::disk('supabase')->put('minutes-of-meeting/new-mom.pdf', 'new');
        $mom->update([
            'attachments' => ['keep.pdf', 'new-mom.pdf'],
        ]);
        Storage::disk('supabase')->assertMissing('minutes-of-meeting/old-mom.pdf');
        Storage::disk('supabase')->assertExists('minutes-of-meeting/keep.pdf');
        Storage::disk('supabase')->assertExists('minutes-of-meeting/new-mom.pdf');
    }

    public function test_update_without_new_file_keeps_existing_files(): void
    {
        $admin = User::factory()->create([
            'role' => 'manager',
            'photo' => 'users/avatar.png',
            'banner' => 'banners/banner.png',
        ]);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
        ]);
        $doc = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Dokumen Tetap',
            'file_path' => 'documents/steady.pdf',
        ]);
        $track = AudioTrack::create([
            'title' => 'Lagu Awal',
            'filename' => 'steady.mp3',
            'path' => 'audio/steady.mp3',
            'disk' => 'supabase',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $admin->id,
        ]);
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'attachments' => ['steady-mom.pdf'],
        ]);

        Storage::disk('supabase')->put('users/avatar.png', 'data');
        Storage::disk('supabase')->put('banners/banner.png', 'data');
        Storage::disk('supabase')->put('documents/steady.pdf', 'data');
        Storage::disk('supabase')->put('audio/steady.mp3', 'data');
        Storage::disk('supabase')->put('minutes-of-meeting/steady-mom.pdf', 'data');

        $this->actingAs($admin)->put(route('profile.update'), [
            'name' => 'Nama Diubah',
            'email' => $admin->email,
        ])->assertRedirect(route('profile.index'));

        // Updating with equivalent normalized path must also preserve file
        $admin->update(['photo' => 'avatar.png']);

        $this->actingAs($admin)->put(route('project.update', $project->id), [
            'project_name' => 'Project Diubah',
            'client_id' => $client->id,
            'client_document' => [
                [
                    'id' => $doc->id,
                    'document_name' => 'Nama Dokumen Diubah',
                ],
            ],
        ])->assertRedirect(route('project.index'));

        $this->actingAs($admin)->putJson(route('audio-tracks.update', $track->id), [
            'title' => 'Judul Lagu Diubah',
        ])->assertOk();

        $this->actingAs($admin)->put(route('minutes-of-meeting.update', $mom->id), [
            'project_id' => $project->id,
            'meeting_date' => now()->format('Y-m-d'),
            'topic' => 'Topik MoM Diubah',
        ])->assertRedirect(route('minutes-of-meeting.index'));

        Storage::disk('supabase')->assertExists('users/avatar.png');
        Storage::disk('supabase')->assertExists('banners/banner.png');
        Storage::disk('supabase')->assertExists('documents/steady.pdf');
        Storage::disk('supabase')->assertExists('audio/steady.mp3');
        Storage::disk('supabase')->assertExists('minutes-of-meeting/steady-mom.pdf');
    }

    public function test_delete_record_removes_associated_storage_files(): void
    {
        $admin = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'photo' => 'staff-photo.png',
            'banner' => 'staff-banner.png',
        ]);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
        ]);
        $doc = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Doc Hapus',
            'file_path' => 'documents/delete-me.pdf',
        ]);
        $track = AudioTrack::create([
            'title' => 'Audio Hapus',
            'filename' => 'delete-me.mp3',
            'path' => 'audio/delete-me.mp3',
            'disk' => 'supabase',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $admin->id,
        ]);
        $mom = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'attachments' => ['delete-mom-1.pdf', 'delete-mom-2.pdf'],
        ]);

        Storage::disk('supabase')->put('users/staff-photo.png', '1');
        Storage::disk('supabase')->put('banners/staff-banner.png', '1');
        Storage::disk('supabase')->put('documents/delete-me.pdf', '1');
        Storage::disk('supabase')->put('audio/delete-me.mp3', '1');
        Storage::disk('supabase')->put('minutes-of-meeting/delete-mom-1.pdf', '1');
        Storage::disk('supabase')->put('minutes-of-meeting/delete-mom-2.pdf', '1');

        $this->actingAs($admin)->deleteJson(route('project.document.delete', $doc->id))->assertOk();
        $this->actingAs($admin)->deleteJson(route('audio-tracks.destroy', $track->id))->assertOk();
        $this->actingAs($admin)->deleteJson(route('minutes-of-meeting.destroy', $mom->id))->assertOk();
        $this->actingAs($admin)->deleteJson(route('user-management.destroy', $staff->id))->assertOk();

        Storage::disk('supabase')->assertMissing('documents/delete-me.pdf');
        Storage::disk('supabase')->assertMissing('audio/delete-me.mp3');
        Storage::disk('supabase')->assertMissing('minutes-of-meeting/delete-mom-1.pdf');
        Storage::disk('supabase')->assertMissing('minutes-of-meeting/delete-mom-2.pdf');
        Storage::disk('supabase')->assertMissing('users/staff-photo.png');
        Storage::disk('supabase')->assertMissing('banners/staff-banner.png');
    }

    public function test_bulk_delete_and_cascade_force_delete_clean_up_files_while_soft_delete_preserves_them(): void
    {
        $admin = User::factory()->create(['role' => 'manager']);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
        ]);
        ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Cascade Doc',
            'file_path' => 'documents/cascade-doc.pdf',
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'attachments' => ['cascade-mom.pdf'],
        ]);

        // Separate project for bulk query delete test
        $otherProject = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
        ]);
        ProjectDocument::create([
            'project_id' => $otherProject->id,
            'name' => 'Bulk Doc 1',
            'file_path' => 'documents/bulk-1.pdf',
        ]);
        ProjectDocument::create([
            'project_id' => $otherProject->id,
            'name' => 'Bulk Doc 2',
            'file_path' => 'documents/bulk-2.pdf',
        ]);

        Storage::disk('supabase')->put('documents/cascade-doc.pdf', '1');
        Storage::disk('supabase')->put('minutes-of-meeting/cascade-mom.pdf', '1');
        Storage::disk('supabase')->put('documents/bulk-1.pdf', '1');
        Storage::disk('supabase')->put('documents/bulk-2.pdf', '1');

        // Soft deleting a project must NOT delete child document / MoM files
        $project->delete();
        Storage::disk('supabase')->assertExists('documents/cascade-doc.pdf');
        Storage::disk('supabase')->assertExists('minutes-of-meeting/cascade-mom.pdf');

        // Bulk delete via query builder must delete files
        ProjectDocument::where('project_id', $otherProject->id)->delete();
        Storage::disk('supabase')->assertMissing('documents/bulk-1.pdf');
        Storage::disk('supabase')->assertMissing('documents/bulk-2.pdf');

        // ClientController::destroy runs Project::onlyTrashed()->where('client_id', ...)->forceDelete()
        // Delete active $otherProject first so client can be deleted
        $otherProject->forceDelete();
        $this->actingAs($admin)->delete(route('client.destroy', $client->id))->assertRedirect();

        Storage::disk('supabase')->assertMissing('documents/cascade-doc.pdf');
        Storage::disk('supabase')->assertMissing('minutes-of-meeting/cascade-mom.pdf');
    }

    public function test_storage_delete_failure_does_not_fail_main_operation_and_logs_without_leaking_credentials(): void
    {
        $admin = User::factory()->create([
            'role' => 'manager',
            'photo' => 'users/will-fail-delete.png',
        ]);

        $warningLogs = [];
        Log::listen(function ($entry) use (&$warningLogs) {
            if ($entry->level === 'warning') {
                $warningLogs[] = [
                    'message' => $entry->message,
                    'context' => $entry->context,
                ];
            }
        });

        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('exists')
            ->with('users/will-fail-delete.png')
            ->andReturn(true);
        $failingDisk->shouldReceive('delete')
            ->with('users/will-fail-delete.png')
            ->andThrow(new \RuntimeException(
                'S3 delete failed with Credential=test-supabase-access-key-9999 and secret test-supabase-secret-token-9999 and Bearer secret-jwt-xyz'
            ));

        Storage::set('supabase', $failingDisk);

        // Main DB update must still succeed even though bucket deletion throws
        $updated = $admin->update(['photo' => 'users/new-avatar.png']);
        $this->assertTrue($updated);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'photo' => 'users/new-avatar.png',
        ]);

        $this->assertNotEmpty($warningLogs);
        $serialized = json_encode($warningLogs);
        $this->assertStringNotContainsString('test-supabase-access-key-9999', $serialized);
        $this->assertStringNotContainsString('test-supabase-secret-token-9999', $serialized);
        $this->assertStringNotContainsString('secret-jwt-xyz', $serialized);
        $this->assertStringContainsString('[REDACTED]', $serialized);
    }

    public function test_shared_file_referenced_by_another_record_is_not_deleted_until_last_reference_removed(): void
    {
        $userA = User::factory()->create(['photo' => 'users/shared-avatar.png']);
        $userB = User::factory()->create(['photo' => 'shared-avatar.png']);

        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $userA->id,
        ]);

        $docA = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Shared A',
            'file_path' => 'documents/shared.pdf',
        ]);
        $docB = ProjectDocument::create([
            'project_id' => $project->id,
            'name' => 'Shared B',
            'file_path' => 'documents/shared.pdf',
        ]);

        $momA = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $userA->id,
            'attachments' => ['shared-mom.pdf'],
        ]);
        $momB = MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $userA->id,
            'attachments' => ['minutes-of-meeting/shared-mom.pdf'],
        ]);

        Storage::disk('supabase')->put('users/shared-avatar.png', 'avatar');
        Storage::disk('supabase')->put('documents/shared.pdf', 'doc');
        Storage::disk('supabase')->put('minutes-of-meeting/shared-mom.pdf', 'mom');

        // Delete / update first records -> files MUST remain because second records reference them
        $userA->update(['photo' => 'users/other.png']);
        $docA->delete();
        $momA->delete();

        Storage::disk('supabase')->assertExists('users/shared-avatar.png');
        Storage::disk('supabase')->assertExists('documents/shared.pdf');
        Storage::disk('supabase')->assertExists('minutes-of-meeting/shared-mom.pdf');

        // Delete remaining records -> now files are unreferenced and MUST be deleted
        $userB->delete();
        $docB->delete();
        $momB->delete();

        Storage::disk('supabase')->assertMissing('users/shared-avatar.png');
        Storage::disk('supabase')->assertMissing('documents/shared.pdf');
        Storage::disk('supabase')->assertMissing('minutes-of-meeting/shared-mom.pdf');
    }

    public function test_transaction_rollback_does_not_delete_old_files(): void
    {
        $user = User::factory()->create(['photo' => 'users/rollback-keep.png']);
        $track = AudioTrack::create([
            'title' => 'Rollback Track',
            'filename' => 'rollback-keep.mp3',
            'path' => 'audio/rollback-keep.mp3',
            'disk' => 'supabase',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $user->id,
        ]);

        Storage::disk('supabase')->put('users/rollback-keep.png', 'avatar');
        Storage::disk('supabase')->put('audio/rollback-keep.mp3', 'audio');

        try {
            DB::transaction(function () use ($user, $track) {
                $user->update(['photo' => 'users/new-never-committed.png']);
                $track->delete();

                throw new \RuntimeException('Simulated database failure');
            });
            $this->fail('Expected exception to trigger rollback.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated database failure', $e->getMessage());
        }

        // Database changes rolled back AND storage files must still exist
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'photo' => 'users/rollback-keep.png',
        ]);
        $this->assertDatabaseHas('audio_tracks', [
            'id' => $track->id,
        ]);
        Storage::disk('supabase')->assertExists('users/rollback-keep.png');
        Storage::disk('supabase')->assertExists('audio/rollback-keep.mp3');
    }

    public function test_path_validator_rejects_empty_root_traversal_external_and_outside_folder_paths(): void
    {
        $invalidInputs = [
            null,
            '',
            '   ',
            '/',
            '/etc/passwd',
            '/users/avatar.png',
            '..',
            '../secret.txt',
            'users/../secret.png',
            'users/..',
            'users/',
            'users//avatar.png',
            'users\\avatar.png',
            'other/file.txt',
            'https://example.com/avatar.png',
        ];

        foreach ($invalidInputs as $input) {
            $this->assertNull(
                StorageCleanupService::normalizeAndValidatePath($input, 'users'),
                'Expected invalid path to be rejected: ' . var_export($input, true)
            );
        }

        $this->assertSame(
            'users/avatar.png',
            StorageCleanupService::normalizeAndValidatePath('avatar.png', 'users')
        );
        $this->assertSame(
            'users/avatar.png',
            StorageCleanupService::normalizeAndValidatePath('users/avatar.png', 'users')
        );
        $this->assertNull(
            StorageCleanupService::normalizeAndValidatePath('documents/doc.pdf', 'users')
        );
    }
}
