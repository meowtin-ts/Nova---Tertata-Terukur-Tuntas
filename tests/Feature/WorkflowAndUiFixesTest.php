<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowAndUiFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staffOne;

    protected User $staffTwo;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('supabase');
        Storage::fake('public');

        config([
            'filesystems.media_disk' => 'supabase',
            'filesystems.disks.supabase.key' => 'test-key',
            'filesystems.disks.supabase.secret' => 'test-secret',
            'filesystems.disks.supabase.bucket' => 'nova-media-test',
            'filesystems.disks.supabase.endpoint' => 'http://localhost.invalid/storage/v1/s3',
            'filesystems.disks.supabase.url' => 'http://localhost.invalid/storage/v1/object/public/nova-media-test',
        ]);

        $this->admin = User::factory()->create(['role' => 'manager', 'name' => 'Admin Nova']);
        $this->manager = User::factory()->create(['role' => 'manager', 'name' => 'Ahmad Matiinu Solihin']);
        $this->staffOne = User::factory()->create(['role' => 'staff', 'name' => 'Staff Satu', 'manager_id' => $this->manager->id]);
        $this->staffTwo = User::factory()->create(['role' => 'staff', 'name' => 'Staff Dua', 'manager_id' => $this->manager->id]);
        $this->client = Client::factory()->create(['client_name' => 'PT Mitra Utama']);
    }

    public function test_dashboard_displays_exact_project_progress_0_and_15_without_auto_override(): void
    {
        $this->actingAs($this->admin)->post(route('project.store'), [
            'project_name' => 'Proyek Nol Persen',
            'client_id' => $this->client->id,
            'status' => 'running',
            'progress' => 0,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('project.store'), [
            'project_name' => 'Proyek Lima Belas Persen',
            'client_id' => $this->client->id,
            'status' => 'running',
            'progress' => 15,
        ])->assertRedirect();

        $p0 = Project::where('project_name', 'Proyek Nol Persen')->firstOrFail();
        $p15 = Project::where('project_name', 'Proyek Lima Belas Persen')->firstOrFail();
        $this->assertSame(0, $p0->progress);
        $this->assertSame(15, $p15->progress);

        $dashboard = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Proyek Nol Persen');
        $dashboard->assertSee('&bull; 0%', false);
        $dashboard->assertSee('Proyek Lima Belas Persen');
        $dashboard->assertSee('&bull; 15%', false);

        // Editing progress back to 0 keeps 0%
        $this->actingAs($this->admin)->put(route('project.update', $p15->id), [
            'project_name' => 'Proyek Lima Belas Persen',
            'client_id' => $this->client->id,
            'status' => 'completed',
            'progress' => 0,
        ])->assertRedirect();

        $this->assertSame(0, $p15->fresh()->progress);
    }

    public function test_client_detail_includes_created_projects_and_index_renders_dropdown_controls(): void
    {
        $p1 = Project::factory()->create([
            'client_id' => $this->client->id,
            'project_name' => 'Project Klien A',
            'progress' => 20,
            'created_by' => $this->admin->id,
        ]);
        $p2 = Project::factory()->create([
            'client_id' => $this->client->id,
            'project_name' => 'Project Klien B',
            'progress' => 55,
            'created_by' => $this->admin->id,
        ]);

        $res = $this->actingAs($this->admin)->getJson(route('client.show', $this->client->id));
        $res->assertStatus(200);
        $projectNames = collect($res->json('data.projects'))->pluck('project_name')->all();
        $this->assertContains($p1->project_name, $projectNames);
        $this->assertContains($p2->project_name, $projectNames);

        $index = $this->actingAs($this->admin)->get(route('client'));
        $index->assertStatus(200);
        $index->assertSee('show_client_projects_toggle', false);
        $index->assertSee('show_client_projects_select', false);
    }

    public function test_multi_select_staff_assignment_and_authorization(): void
    {
        $this->actingAs($this->manager)->post(route('project.store'), [
            'project_name' => 'Proyek Multi Staff',
            'client_id' => $this->client->id,
            'progress' => 100,
            'client_tasks' => [
                [
                    'nama' => 'Integrasi API',
                    'note' => 'Kerjakan bersama',
                    'deadline' => now()->addDays(5)->format('Y-m-d'),
                    'user_ids' => [$this->staffOne->id, $this->staffTwo->id],
                ],
            ],
        ])->assertRedirect();

        $project = Project::where('project_name', 'Proyek Multi Staff')->firstOrFail();
        $task = ProjectTask::where('project_id', $project->id)->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$this->staffOne->id, $this->staffTwo->id],
            $task->assigneeIds()
        );

        // Both staffOne and staffTwo appear on project show and can toggle the task
        $show = $this->actingAs($this->staffTwo)->get(route('project.show', $project->id));
        $show->assertStatus(200);
        $show->assertSee('Staff Satu, Staff Dua');

        $toggleRes = $this->actingAs($this->staffTwo)->putJson(route('dashboard.targets.toggle', $task->id), [
            'completed' => true,
        ]);
        $toggleRes->assertStatus(200)
            ->assertJson([
                'status' => true,
                'project_progress' => 100,
                'project_status' => 'completed',
            ]);
    }

    public function test_mom_participants_show_name_with_role_format(): void
    {
        $project = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->manager->id,
        ]);

        $createPage = $this->actingAs($this->admin)->get(route('minutes-of-meeting.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Ahmad Matiinu Solihin (Manager)');
        $createPage->assertSee('Staff Satu (Staff)');

        $mom = MinutesOfMeeting::create([
            'project_id' => $project->id,
            'meeting_date' => '2026-12-15',
            'meeting_time' => '10:00:00',
            'location' => 'Ruang Rapat',
            'topic' => 'Review Sprint',
            'participants' => json_encode([$this->manager->id, $this->staffOne->id]),
            'created_by' => $this->admin->id,
        ]);

        $detail = $this->actingAs($this->admin)->getJson(route('minutes-of-meeting.show', $mom->id));
        $detail->assertStatus(200);
        $this->assertStringContainsString('Ahmad Matiinu Solihin (Manager)', (string) $detail->json('data.participants'));
        $this->assertStringContainsString('Staff Satu (Staff)', (string) $detail->json('data.participants'));
    }

    public function test_target_proyek_requires_100_percent_and_manager_report_removes_kanban(): void
    {
        $incompleteProject = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->manager->id,
            'project_name' => 'Proyek Setengah Jalan',
            'status' => 'running',
            'progress' => 45,
        ]);
        $incompleteTask = ProjectTask::factory()->create([
            'project_id' => $incompleteProject->id,
            'user_id' => $this->staffOne->id,
            'status' => 'running',
            'nama' => 'Task Proyek 45 Persen',
        ]);

        $readyProject = Project::factory()->create([
            'client_id' => $this->client->id,
            'created_by' => $this->manager->id,
            'project_name' => 'Proyek Siap Selesai',
            'status' => 'running',
            'progress' => 100,
        ]);
        $readyTask = ProjectTask::factory()->create([
            'project_id' => $readyProject->id,
            'user_id' => $this->staffOne->id,
            'status' => 'running',
            'nama' => 'Task Proyek 100 Persen',
        ]);

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('manager-report.project-status'));

        $reportPage = $this->actingAs($this->manager)->get(route('manager-report'));
        $reportPage->assertStatus(200);
        $reportPage->assertDontSee('Alur Kanban & Penyelesaian Project', false);
        $reportPage->assertDontSee('managerKanbanBoard');
        $reportPage->assertSee('Progres Project');

        $this->actingAs($this->manager)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Distribusi Akun & Tata Kelola Role', false)
            ->assertDontSee('Beban Kerja Anggota Tim');

        // Below 100% -> cannot be checked, requires verification popup data
        $blocked = $this->actingAs($this->manager)->putJson(route('dashboard.targets.toggle', $incompleteTask->id), [
            'completed' => true,
        ]);
        $blocked->assertStatus(422)
            ->assertJson([
                'status' => false,
                'requires_verification' => true,
                'project_progress' => 45,
            ]);
        $this->assertSame('running', $incompleteTask->fresh()->status);
        $this->assertSame('running', $incompleteProject->fresh()->status);

        // At exactly 100% -> can be checked and project enters Selesai in Manager Report
        $completed = $this->actingAs($this->manager)->putJson(route('dashboard.targets.toggle', $readyTask->id), [
            'completed' => true,
        ]);
        $completed->assertStatus(200)
            ->assertJson([
                'status' => true,
                'task_status' => 'completed',
                'project_progress' => 100,
                'project_status' => 'completed',
            ]);
        $this->assertSame('completed', $readyProject->fresh()->status);

        $this->actingAs($this->manager)->get(route('manager-report'))
            ->assertStatus(200)
            ->assertSee('data-report-stat="completed">1</h2>', false);
    }

    public function test_activity_log_excludes_cosmetic_profile_and_settings_actions(): void
    {
        // 1. Adding, updating, and deleting profile/settings background music must NOT be logged
        $this->actingAs($this->staffOne)->postJson(route('audio-tracks.store'), [
            'title' => 'Lagu Lofi Kerja',
            'audio' => UploadedFile::fake()->create('lofi.mp3', 100, 'audio/mpeg'),
        ])->assertStatus(200);

        $track = AudioTrack::where('uploaded_by', $this->staffOne->id)->firstOrFail();

        $this->actingAs($this->staffOne)->putJson(route('audio-tracks.update', $track->id), [
            'title' => 'Lagu Lofi Baru',
        ])->assertStatus(200);

        $this->actingAs($this->staffOne)->deleteJson(route('audio-tracks.destroy', $track->id))
            ->assertStatus(200);

        $this->assertSame(0, ActivityLog::where('subject_type', AudioTrack::class)->count());

        // 2. Changing profile photo/GIF, banner/GIF, or position/zoom must NOT be logged
        $this->actingAs($this->staffOne)->put(route('profile.update'), [
            'name' => $this->staffOne->name,
            'email' => $this->staffOne->email,
            'pic_user' => $this->staffOne->pic_user,
            'photo' => UploadedFile::fake()->image('avatar.gif'),
            'banner' => UploadedFile::fake()->image('banner.gif'),
            'photo_pos_x' => 42,
            'photo_pos_y' => 60,
            'photo_zoom' => 1.5,
            'banner_pos_x' => 30,
            'banner_pos_y' => 70,
            'banner_zoom' => 1.25,
        ])->assertRedirect(route('profile.index'));

        $this->actingAs($this->staffOne)->deleteJson(route('profile.photo.delete'))->assertStatus(200);
        $this->actingAs($this->staffOne)->deleteJson(route('profile.banner.delete'))->assertStatus(200);

        $this->assertSame(
            0,
            ActivityLog::where('subject_type', User::class)
                ->where('subject_id', $this->staffOne->id)
                ->whereIn('action', ['upload', 'replace_file', 'delete_file', 'update'])
                ->count()
        );

        // 3. Changing personal preferences in Settings must NOT be logged
        $this->actingAs($this->staffOne)->putJson(route('settings.preferences.update'), [
            'theme' => 'dark',
            'language' => 'en',
            'timezone' => 'Asia/Jakarta',
            'items_per_page' => 25,
            'notifications_enabled' => true,
            'email_notifications' => false,
        ])->assertStatus(200);

        $this->actingAs($this->staffOne)->deleteJson(route('settings.preferences.reset'))->assertStatus(200);

        $this->assertSame(0, ActivityLog::where('subject_type', UserSetting::class)->count());

        // 4. Workspace AppSetting and Project changes STILL get logged
        AppSetting::create([
            'setting_key' => 'custom_flag',
            'setting_label' => 'Custom Flag',
            'setting_value' => '1',
            'setting_group' => 'general',
            'updated_by' => $this->admin->id,
        ]);

        $this->assertSame(1, ActivityLog::where('subject_type', AppSetting::class)->count());
    }

    public function test_vanilla_calendar_pro_and_delete_dialog_safeguards_present_in_modules(): void
    {
        $formControls = file_get_contents(resource_path('js/modules/form-controls.js')) ?: '';
        $this->assertStringContainsString("from 'vanilla-calendar-pro'", $formControls);
        $this->assertStringContainsString('ensureCalendarCleanupObserver', $formControls);

        $confirmDialog = file_get_contents(resource_path('js/modules/confirm-dialog.js')) ?: '';
        $this->assertStringContainsString('_novaCancelPendingHide', $confirmDialog);
        $this->assertStringContainsString('syncBackdropAndBody', $confirmDialog);

        $momForm = file_get_contents(resource_path('views/pages/minutes-of-meeting/scripts/form.blade.php')) ?: '';
        $this->assertStringContainsString('.nova-datepicker', $momForm);
    }
}
