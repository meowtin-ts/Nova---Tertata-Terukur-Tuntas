<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Notifikasi adalah efek samping: kegagalannya tidak boleh membatalkan
 * aksi bisnis (edit project) yang memicunya.
 */
class NotificationResilienceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Client $client;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager']);
        User::factory()->create(['role' => 'manager']);
        $this->client = Client::factory()->create();
        $this->project = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->admin->id,
            'project_name' => 'Nama Asli',
        ]);
    }

    public function test_project_update_still_succeeds_when_notification_insert_fails(): void
    {
        Log::spy();

        DB::listen(function ($query) {
            if (str_contains($query->sql, 'insert into "notifications"')) {
                throw new \RuntimeException('simulated notification failure');
            }
        });

        $response = $this->actingAs($this->admin)->put(route('project.update', $this->project->id), [
            'project_name' => 'Nama Setelah Gagal Notif',
            'client_id' => $this->client->id,
            'client_tasks' => [],
        ]);

        $response->assertRedirect(route('project.index'));

        // Data utama tetap tersimpan...
        $this->assertSame('Nama Setelah Gagal Notif', $this->project->fresh()->project_name);
        // ...dan kegagalan notifikasi tercatat, bukan ditelan diam-diam.
        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message) => str_contains((string) $message, 'Notification dispatch failed'))
            ->atLeast()
            ->once();
    }

    public function test_project_update_still_succeeds_when_recipient_lookup_fails(): void
    {
        Log::spy();

        DB::listen(function ($query) {
            if (str_contains($query->sql, 'project_task_user')) {
                throw new \RuntimeException('simulated recipient lookup failure');
            }
        });

        $response = $this->actingAs($this->admin)->put(route('project.update', $this->project->id), [
            'project_name' => 'Nama Setelah Gagal Lookup',
            'client_id' => $this->client->id,
            'client_tasks' => [],
        ]);

        $response->assertRedirect(route('project.index'));
        $this->assertSame('Nama Setelah Gagal Lookup', $this->project->fresh()->project_name);
    }

    /**
     * real DB error di dalam attempt() ditelan, dicatat, dan tidak melempar
     * ke pemanggil. (Isolasi savepoint untuk PostgreSQL dibuktikan manual:
     * tanpa DB::transaction bersarang, PG membalas SQLSTATE 25P02 dan seluruh
     * transaksi luar ikut batal — lihat catatan di NotificationService::attempt.)
     */
    public function test_attempt_swallows_real_database_error_and_logs_it(): void
    {
        Log::spy();

        $result = \App\Services\NotificationService::attempt('simulasi.gagal', function () {
            DB::statement('INSERT INTO notifications (user_id, type, title, body) VALUES (-999, null, null, null)');
        });

        $this->assertNull($result);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message) => str_contains((string) $message, 'Notification dispatch failed: simulasi.gagal'))
            ->once();
    }

    public function test_notification_success_path_is_unaffected(): void
    {
        $this->actingAs($this->admin)->put(route('project.update', $this->project->id), [
            'project_name' => 'Nama Normal',
            'client_id' => $this->client->id,
            'client_tasks' => [],
        ])->assertRedirect(route('project.index'));

        $this->assertSame('Nama Normal', $this->project->fresh()->project_name);

        $otherManager = User::where('role', 'manager')->where('id', '!=', $this->admin->id)->firstOrFail();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $otherManager->id,
            'type' => 'project.updated',
            'notifiable_id' => $this->project->id,
        ]);
        // Pembuat perubahan tidak menerima notifikasi untuk aksinya sendiri.
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->admin->id,
            'type' => 'project.updated',
        ]);
    }

    public function test_batched_insert_creates_one_row_per_recipient(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $task = \App\Models\ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $staff->id,
        ]);
        $task->assignees()->sync([$staff->id]);
        $otherManager = User::where('role', 'manager')->where('id', '!=', $this->admin->id)->firstOrFail();

        \App\Services\NotificationService::notifyProjectUpdated($this->project, $this->admin->id);

        // Penerima: manager lain + staff yang punya task. Aktor (manager pembuat perubahan) dilewati.
        $this->assertSame(2, Notification::where('type', 'project.updated')->count());
        $this->assertSame(1, Notification::where('type', 'project.updated')->where('user_id', $otherManager->id)->count());
        $this->assertSame(1, Notification::where('type', 'project.updated')->where('user_id', $staff->id)->count());
        // created_at terisi walau memakai insert() massal.
        $this->assertNotNull(Notification::where('type', 'project.updated')->first()->created_at);
    }

    public function test_notification_dispatch_stays_within_a_small_query_budget(): void
    {
        // Banyak penerima: query tidak boleh bertambah seiring jumlah mereka.
        $staff = User::factory()->count(8)->create(['role' => 'staff']);
        $task = \App\Models\ProjectTask::factory()->create([
            'project_id' => $this->project->id,
            'user_id' => $staff->first()->id,
        ]);
        $task->assignees()->sync($staff->pluck('id')->all());

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        \App\Services\NotificationService::notifyProjectUpdated($this->project, $this->admin->id);

        // 1 penerima manager + 8 staff = 9 baris notifikasi
        $this->assertSame(9, Notification::where('type', 'project.updated')->count());
        $this->assertLessThanOrEqual(5, $queries, "Notifikasi memakai {$queries} query; seharusnya tidak bertambah per penerima.");
    }
}
