<?php

namespace Tests\Feature;

use App\Models\AudioTrack;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class NovaEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_handles_plaintext_and_md5_passwords_without_bcrypt_exception_and_upgrades_hash(): void
    {
        $plainUser = User::factory()->create(['email' => 'plain@nova.test', 'role' => 'staff']);
        DB::table('users')->where('id', $plainUser->id)->update(['password' => 'secret123']);

        $res1 = $this->post('/login', ['email' => 'plain@nova.test', 'password' => 'wrongpass']);
        $res1->assertSessionHasErrors('email');

        $res2 = $this->post('/login', ['email' => 'plain@nova.test', 'password' => 'secret123']);
        $res2->assertRedirect('/');
        $this->assertAuthenticatedAs($plainUser->fresh());

        $upgraded1 = DB::table('users')->where('id', $plainUser->id)->value('password');
        $this->assertSame('bcrypt', password_get_info($upgraded1)['algoName']);
        $this->assertTrue(Hash::check('secret123', $upgraded1));

        $this->post('/logout');

        $md5User = User::factory()->create(['email' => 'md5@nova.test', 'role' => 'staff']);
        DB::table('users')->where('id', $md5User->id)->update(['password' => md5('legacy456')]);

        $res3 = $this->post('/login', ['email' => 'md5@nova.test', 'password' => 'legacy456']);
        $res3->assertRedirect('/');
        $this->assertAuthenticatedAs($md5User->fresh());

        $upgraded2 = DB::table('users')->where('id', $md5User->id)->value('password');
        $this->assertSame('bcrypt', password_get_info($upgraded2)['algoName']);
    }

    public function test_google_oauth_configuration_and_callback_flow(): void
    {
        $this->assertNotEmpty(config('services.google.client_id'));
        $this->assertNotEmpty(config('services.google.client_secret'));

        $redirectRes = $this->get(route('auth.google'));
        $redirectRes->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', (string) $redirectRes->headers->get('Location'));

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-uid-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn('oauth-user@nova.test');
        $socialiteUser->shouldReceive('getName')->andReturn('OAuth User');
        $socialiteUser->shouldReceive('getNickname')->andReturn('oauth');

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $cbRes = $this->get(route('auth.google.callback'));
        $cbRes->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'email' => 'oauth-user@nova.test',
            'role' => 'staff',
        ]);
        $this->assertAuthenticated();
    }

    public function test_chatbot_accessible_and_rotates_fallback_api_keys(): void
    {
        Cache::flush();
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->get(route('chatbot.index'))
            ->assertStatus(200)
            ->assertSee('Support')
            ->assertSee('Chatbot');

        Http::fake([
            'openrouter.ai/*' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limited']], 429)
                ->push([
                    'model' => 'openrouter/free',
                    'choices' => [[
                        'message' => ['content' => 'Halo! Ini respons dari Key cadangan.'],
                    ]],
                ], 200),
        ]);

        $res = $this->actingAs($staff)->postJson(route('chatbot.ask'), [
            'message' => 'Halo Nova AI',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('reply', 'Halo! Ini respons dari Key cadangan.')
            ->assertJsonPath('meta.key_slot', 2)
            ->assertJsonPath('meta.fallback', false);

        // Verify key rotation advances and falls back cleanly when all keys fail
        Http::fake([
            'openrouter.ai/*' => Http::response(['error' => 'Unavailable'], 503),
        ]);

        $service = app(ChatbotService::class);
        $fallbackResult = $service->ask('Test offline', [], $staff, ['projects' => 2, 'pending_tasks' => 1, 'moms' => 3]);
        $this->assertTrue($fallbackResult['fallback']);
        $this->assertStringContainsString('Proyek Terkait', $fallbackResult['reply']);
    }

    public function test_user_management_rbac_for_admin_and_manager(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin1@nova.test']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'email' => 'admin2@nova.test']);
        $manager = User::factory()->create(['role' => 'manager', 'email' => 'mgr@nova.test']);
        $staff = User::factory()->create(['role' => 'staff', 'email' => 'stf@nova.test', 'manager_id' => $manager->id]);

        // Admin sees all accounts including fellow Admin, but has no Edit/Delete for fellow Admin
        $adminDt = $this->actingAs($admin)->getJson(route('user-management.datatable'));
        $adminDt->assertStatus(200);
        $rows = collect($adminDt->json('data'))->keyBy('id');

        $this->assertTrue($rows->has($otherAdmin->id));
        $this->assertStringNotContainsString('btn-edit', $rows[$otherAdmin->id]['action']);
        $this->assertStringNotContainsString('btn-delete', $rows[$otherAdmin->id]['action']);
        $this->assertStringContainsString('btn-edit', $rows[$manager->id]['action']);
        $this->assertStringContainsString('btn-delete', $rows[$staff->id]['action']);

        // Admin cannot edit/update/delete fellow Admin via endpoints
        $this->actingAs($admin)->get(route('user-management.edit', $otherAdmin->id))->assertForbidden();
        $this->actingAs($admin)->putJson(route('user-management.update', $otherAdmin->id), [
            'name' => 'Hacked',
            'email' => $otherAdmin->email,
            'role' => 'staff',
        ])->assertForbidden();
        $this->actingAs($admin)->deleteJson(route('user-management.destroy', $otherAdmin->id))->assertForbidden();

        // Manager sees all accounts across all roles in read-only mode
        $mgrDt = $this->actingAs($manager)->getJson(route('user-management.datatable'));
        $mgrDt->assertStatus(200);
        $mgrRows = collect($mgrDt->json('data'))->keyBy('id');

        $this->assertTrue($mgrRows->has($admin->id));
        $this->assertTrue($mgrRows->has($staff->id));
        foreach ($mgrRows as $row) {
            $this->assertStringNotContainsString('btn-edit', $row['action']);
            $this->assertStringNotContainsString('btn-delete', $row['action']);
        }

        // Manager cannot create, edit, update, or delete any account
        $this->actingAs($manager)->get(route('user-management.create'))->assertForbidden();
        $this->actingAs($manager)->postJson(route('user-management.store'), [
            'name' => 'New',
            'email' => 'x@nova.test',
            'password' => 'password123',
        ])->assertForbidden();
        $this->actingAs($manager)->putJson(route('user-management.update', $staff->id), [
            'name' => 'Nope',
            'email' => $staff->email,
        ])->assertForbidden();
        $this->actingAs($manager)->deleteJson(route('user-management.destroy', $staff->id))->assertForbidden();
    }

    public function test_role_dashboards_and_target_proyek_kanban_sync(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff', 'manager_id' => $manager->id]);
        $client = Client::factory()->create(['client_name' => 'PT Klien Uji']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $manager->id,
            'progress' => 0,
        ]);
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
            'status' => 'running',
            'nama' => 'Integrasi Kanban Target',
        ]);

        // Distinct role dashboards & modal markers
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('data-role-dashboard="admin"', false)
            ->assertSee('modalWeeklyPerformance')
            ->assertSee('novaRolePerformanceChart')
            ->assertSee('nova-weekly-chart-shell')
            ->assertDontSee('novaRoleStatsBody')
            ->assertSee('Semua Role Kecuali Admin')
            ->assertSee('js-preview-toggle-task')
            ->assertDontSee('modalProjectTargets');

        $this->actingAs($manager)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('data-role-dashboard="manager"', false)
            ->assertSee('Distribusi Akun & Tata Kelola Role', false)
            ->assertDontSee('Beban Kerja Anggota Tim');

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('data-role-dashboard="staff"', false)
            ->assertSee('Penyelesaian Tugas Saya');

        // Project below 100% -> target task cannot be checked
        $blocked = $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $task->id), [
            'completed' => true,
        ]);

        $blocked->assertStatus(422)
            ->assertJson([
                'status' => false,
                'requires_verification' => true,
                'project_progress' => 0,
            ]);
        $this->assertDatabaseHas('project_tasks', [
            'id' => $task->id,
            'status' => 'running',
        ]);

        // Project at exactly 100% -> task can be checked and project becomes Selesai
        $project->update(['progress' => 100, 'status' => 'running']);

        $toggleRes = $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $task->id), [
            'completed' => true,
        ]);

        $toggleRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('task_status', 'completed')
            ->assertJsonPath('project_progress', 100)
            ->assertJsonPath('project_status', 'completed');

        $this->assertDatabaseHas('project_tasks', [
            'id' => $task->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'progress' => 100,
            'status' => 'completed',
        ]);
    }

    public function test_database_seeder_accounts_remember_me_and_glassmorphism_error_modal(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $expectedAccounts = [
            'savioradmin@gmail.com' => 'admin',
            'saviormanager@gmail.com' => 'manager',
            // Seeder tidak lagi punya akun "saviorstaff"; staff-nya memakai akun tim asli.
            'radit@gmail.com' => 'staff',
        ];

        foreach ($expectedAccounts as $email => $role) {
            $user = User::where('email', $email)->first();
            $this->assertNotNull($user, "Expected seeded user {$email}");
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('12341234', $user->getRawOriginal('password')));
        }

        // Wrong password triggers Glassmorphism error modal with is-open and preserves remember input
        $badLogin = $this->from(route('login'))->followingRedirects()->post(route('login'), [
            'email' => 'savioradmin@gmail.com',
            'password' => 'wrong-password',
            'remember' => '1',
        ]);
        $badLogin->assertStatus(200)
            ->assertSee('id="novaAuthErrorModal"', false)
            ->assertSee('nova-auth-modal is-open', false)
            ->assertSee('Email atau password yang Anda masukkan salah');

        // Login with Remember Me sets recaller cookie and remember_token
        $okLogin = $this->post(route('login'), [
            'email' => 'savioradmin@gmail.com',
            'password' => '12341234',
            'remember' => '1',
        ]);
        $okLogin->assertRedirect('/');
        $admin = User::where('email', 'savioradmin@gmail.com')->firstOrFail();
        $this->assertNotEmpty($admin->remember_token);
        $okLogin->assertCookie(\Illuminate\Support\Facades\Auth::guard('web')->getRecallerName());

        // Visiting /login while authenticated redirects to dashboard
        $this->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_detail_modals_and_project_show_use_unified_detail_sections(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $client = Client::factory()->create(['client_name' => 'PT Uji Detail']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $admin->id,
            'project_name' => 'Proyek Detail Glass',
            'progress' => 50,
        ]);
        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
            'status' => 'running',
            'nama' => 'Task Detail Kanban',
        ]);

        $this->actingAs($admin)->get(route('project.index'))
            ->assertStatus(200)
            ->assertSee('id="modalShowProject"', false)
            ->assertSee('nova-detail-stack')
            ->assertSee('showProjectPageLink');

        $this->actingAs($admin)->get(route('project.show', $project->id))
            ->assertStatus(200)
            ->assertSee('nova-detail-stack')
            ->assertSee('nova-detail-section')
            ->assertSee('id="projectShowProgressBar"', false)
            ->assertSee('id="projectTasksKanbanView"', false)
            ->assertSee('js-task-view-btn')
            ->assertSee('js-show-task-status');

        $this->actingAs($admin)->getJson(route('project.show', $project->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('project.id', $project->id);

        $this->actingAs($admin)->get(route('client'))
            ->assertStatus(200)
            ->assertSee('id="modalShowClient"', false)
            ->assertSee('nova-detail-stack');

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertStatus(200)
            ->assertSee('id="modalShowSetting"', false)
            ->assertSee('nova-detail-stack');
    }

    public function test_user_management_filter_replaces_manager_filter_with_manager_staff_option(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Filter']);
        $manager = User::factory()->create(['role' => 'manager', 'name' => 'Manager Filter']);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Filter', 'manager_id' => $manager->id]);

        $this->actingAs($admin)->get(route('user-management'))
            ->assertStatus(200)
            ->assertSee('filterUserRole')
            ->assertSee('manager_staff')
            ->assertSee('Manager &amp; Staff', false)
            ->assertDontSee('filterUserManager')
            ->assertDontSee('Semua Manager');

        $this->actingAs($admin)->get(route('user-management.create'))
            ->assertStatus(200)
            ->assertSee('id="managerWrapper"', false);

        $dtRes = $this->actingAs($admin)->getJson(route('user-management.datatable', ['role' => 'manager_staff']));
        $dtRes->assertStatus(200);
        $ids = collect($dtRes->json('data'))->pluck('id')->all();

        $this->assertContains($manager->id, $ids);
        $this->assertContains($staff->id, $ids);
        $this->assertNotContains($admin->id, $ids);
    }

    public function test_chatbot_ui_non_dashboard_prompts_and_db_per_account_history(): void
    {
        Cache::flush();
        $userA = User::factory()->create(['role' => 'staff']);
        $userB = User::factory()->create(['role' => 'manager']);

        $this->actingAs($userA)->get(route('chatbot.index'))
            ->assertStatus(200)
            ->assertSee('novaChatClearBtn')
            ->assertSee('Bersihkan Chat')
            ->assertSee('novaChatHistoryCard')
            ->assertSee('Riwayat Chat')
            ->assertDontSee('sk-or-v1-')
            ->assertDontSee('OPENROUTER_API_KEY')
            ->assertDontSee('API Key Rotation')
            ->assertDontSee('Konteks Workspace Anda')
            ->assertDontSee('Mekanisme API Key Fallback');

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [[
                    'message' => ['content' => 'Berikut langkah mitigasi risiko proyek.'],
                ]],
            ], 200),
        ]);

        $firstAsk = $this->actingAs($userA)->postJson(route('chatbot.ask'), [
            'message' => 'Susun strategi mitigasi risiko proyek',
        ]);
        $firstAsk->assertStatus(200)->assertJsonPath('status', true);
        $convId = $firstAsk->json('conversation.id');
        $this->assertNotNull($convId);

        $this->assertDatabaseHas('chatbot_conversations', [
            'id' => $convId,
            'user_id' => $userA->id,
        ]);
        $this->assertSame(2, ChatbotMessage::where('conversation_id', $convId)->count());

        // Follow-up in same conversation
        $secondAsk = $this->actingAs($userA)->postJson(route('chatbot.ask'), [
            'message' => 'Tambahkan matriks eskalasi',
            'conversation_id' => $convId,
        ]);
        $secondAsk->assertStatus(200)->assertJsonPath('conversation.id', $convId);
        $this->assertSame(4, ChatbotMessage::where('conversation_id', $convId)->count());

        // User B creates own conversation and cannot view or delete User A's conversation
        $userBAsk = $this->actingAs($userB)->postJson(route('chatbot.ask'), [
            'message' => 'Checklist BAST proyek',
        ]);
        $userBAsk->assertStatus(200);
        $userBConvId = $userBAsk->json('conversation.id');

        $this->actingAs($userB)->getJson(route('chatbot.conversations.show', $convId))->assertNotFound();
        $this->actingAs($userB)->deleteJson(route('chatbot.conversations.destroy', $convId))->assertNotFound();

        $userBHistoryIds = collect($this->actingAs($userB)->getJson(route('chatbot.history'))->json('conversations'))
            ->pluck('id')
            ->all();
        $this->assertContains($userBConvId, $userBHistoryIds);
        $this->assertNotContains($convId, $userBHistoryIds);

        // Clear history for User A leaves User B's history intact
        $this->actingAs($userA)->deleteJson(route('chatbot.history.clear'))
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->assertSame(0, ChatbotConversation::where('user_id', $userA->id)->count());
        $this->assertSame(0, ChatbotMessage::where('user_id', $userA->id)->count());
        $this->assertSame(1, ChatbotConversation::where('user_id', $userB->id)->count());
    }

    public function test_profile_edit_removes_playlist_and_settings_merges_dnd_playlist_in_preferences_card(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $track1 = AudioTrack::create([
            'title' => 'Fokus Pagi',
            'filename' => 'focus1.mp3',
            'path' => 'audio/focus1.mp3',
            'disk' => 'public',
            'sort_order' => 0,
            'is_active' => true,
            'uploaded_by' => $user->id,
        ]);
        $track2 = AudioTrack::create([
            'title' => 'Lo-Fi Malam',
            'filename' => 'focus2.mp3',
            'path' => 'audio/focus2.mp3',
            'disk' => 'public',
            'sort_order' => 1,
            'is_active' => true,
            'uploaded_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertDontSee('Playlist Musik')
            ->assertDontSee('playlistContainer')
            ->assertDontSee('audioInput');

        $this->actingAs($user)->get(route('settings.index'))
            ->assertStatus(200)
            ->assertSee('Preferensi Tampilan &amp; Bahasa', false)
            ->assertSee('DND Playlist Musik')
            ->assertSee('settingsPlaylistContainer')
            ->assertSee('settingsMusicDropzone')
            ->assertSee('Fokus Pagi')
            ->assertSee('Lo-Fi Malam')
            ->assertDontSee('Preferensi Pengguna');

        $this->actingAs($user)->get(route('profile.index'))
            ->assertStatus(200)
            ->assertSee('Playlist Musik')
            ->assertSee('profilePlaylistContainer')
            ->assertSee('profileMusicDropzone')
            ->assertSee('Fokus Pagi')
            ->assertSee('Lo-Fi Malam');

        $this->actingAs($user)->putJson(route('audio-tracks.update-order'), [
            'tracks' => [
                ['id' => $track2->id, 'order' => 0],
                ['id' => $track1->id, 'order' => 1],
            ],
        ])->assertStatus(200)->assertJsonPath('status', true);

        $orderedTitles = collect($this->actingAs($user)->getJson(route('audio-tracks.index'))->json('tracks'))
            ->pluck('title')
            ->all();
        $this->assertSame(['Lo-Fi Malam', 'Fokus Pagi'], $orderedTitles);
    }

    public function test_admin_can_delete_manager_or_staff_referenced_by_minutes_of_meetings_and_other_tables(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff', 'manager_id' => $manager->id]);
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $manager->id,
            'updated_by' => $manager->id,
        ]);
        $mom = \App\Models\MinutesOfMeeting::factory()->create([
            'project_id' => $project->id,
            'created_by' => $manager->id,
        ]);
        $staffTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
        ]);

        // Delete manager referenced by MoM, project, and subordinate staff
        $this->actingAs($admin)->deleteJson(route('user-management.destroy', $manager->id))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('users', ['id' => $manager->id]);
        $this->assertDatabaseHas('minutes_of_meetings', ['id' => $mom->id, 'created_by' => null]);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'created_by' => null, 'updated_by' => null]);
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'manager_id' => null]);

        // Delete staff with assigned tasks
        $this->actingAs($admin)->deleteJson(route('user-management.destroy', $staff->id))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        // Task checklist must remain in the project after its assignee is deleted.
        $this->assertDatabaseHas('project_tasks', ['id' => $staffTask->id, 'user_id' => null]);
    }

    public function test_target_proyek_restores_prior_status_and_weekly_chart_uses_smooth_spline(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff', 'manager_id' => $manager->id]);
        $client = Client::factory()->create(['client_name' => 'PT Spline Target']);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $manager->id,
        ]);

        $planningTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
            'status' => 'planning',
            'nama' => 'Task Awal Perencanaan',
        ]);
        $runningTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $staff->id,
            'status' => 'running',
            'nama' => 'Task Awal Berjalan',
        ]);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('data-nova-page="dashboard-index"', false)
            ->assertSee('data-prev-status', false)
            ->assertDontSee('modalProjectTargets', false);

        // Mencentang target hanya boleh setelah progres project 100%
        // (aturan yang sama diuji di test_dashboard_targets...).
        $project->refresh()->update(['progress' => 100, 'status' => 'running']);

        $dashboardScript = file_get_contents(resource_path('views/pages/dashboard/scripts/script.blade.php')) ?: '';
        $this->assertStringContainsString("type: 'line'", $dashboardScript);
        $this->assertStringContainsString("curve: 'smooth'", $dashboardScript);
        $this->assertStringNotContainsString("type: 'bar'", $dashboardScript);

        // Check planning task -> completed
        $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $planningTask->id), ['completed' => true])
            ->assertStatus(200)
            ->assertJsonPath('task_status', 'completed')
            ->assertJsonPath('previous_status', 'planning');

        // Uncheck planning task -> restores 'planning'
        $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $planningTask->id), ['completed' => false])
            ->assertStatus(200)
            ->assertJsonPath('task_status', 'planning');

        // Membuka kembali satu task menurunkan progres project, jadi progres
        // dikembalikan ke 100% sebelum task berikutnya boleh dicentang.
        // refresh() wajib: instance $project masih memegang progress 100 di memori,
        // sehingga update() tanpa refresh tidak akan menulis apa pun ke database.
        $project->refresh()->update(['progress' => 100, 'status' => 'running']);

        // Check & uncheck running task -> restores 'running'
        $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $runningTask->id), ['completed' => true])
            ->assertStatus(200)
            ->assertJsonPath('task_status', 'completed')
            ->assertJsonPath('previous_status', 'running');

        $this->actingAs($staff)->putJson(route('dashboard.targets.toggle', $runningTask->id), ['completed' => false])
            ->assertStatus(200)
            ->assertJsonPath('task_status', 'running');
    }

    public function test_openrouter_rotates_configured_keys_across_requests(): void
    {
        Cache::flush();
        config()->set('services.openrouter.keys', ['test-key-1', 'test-key-2']);
        config()->set('services.openrouter.model', 'openrouter/free');
        config()->set('services.openrouter.fallback_models', []);

        $user = User::factory()->create(['role' => 'staff']);
        $seenAuthHeaders = [];

        Http::fake(function ($request) use (&$seenAuthHeaders) {
            $seenAuthHeaders[] = $request->header('Authorization')[0] ?? null;

            return Http::response([
                'model' => 'openrouter/free',
                'choices' => [[
                    'message' => ['content' => 'OK'],
                ]],
            ], 200);
        });

        $this->actingAs($user)->postJson(route('chatbot.ask'), ['message' => 'Pertanyaan 1'])
            ->assertStatus(200)
            ->assertJsonPath('meta.key_slot', 1);

        $this->actingAs($user)->postJson(route('chatbot.ask'), ['message' => 'Pertanyaan 2'])
            ->assertStatus(200)
            ->assertJsonPath('meta.key_slot', 2);

        $this->assertSame(['Bearer test-key-1', 'Bearer test-key-2'], $seenAuthHeaders);
    }

    public function test_delete_confirm_modal_and_json_endpoints_for_client_mom_and_manager_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $clientA = Client::factory()->create(['client_name' => 'PT Hapus Uji']);
        $clientB = Client::factory()->create(['client_name' => 'PT MoM Uji']);
        $project = Project::factory()->create(['client_id' => $clientB->id, 'created_by' => $admin->id]);
        $mom1 = \App\Models\MinutesOfMeeting::factory()->create(['project_id' => $project->id, 'created_by' => $admin->id]);
        $mom2 = \App\Models\MinutesOfMeeting::factory()->create(['project_id' => $project->id, 'created_by' => $admin->id]);

        $this->actingAs($admin)->get(route('client'))
            ->assertStatus(200)
            ->assertSee('id="novaAlertDialog"', false)
            ->assertSee('data-nova-page="client-index"', false);

        $clientScript = file_get_contents(resource_path('views/pages/client/scripts/script.blade.php')) ?: '';
        $this->assertStringContainsString("$('#clientTable').on('click', '.btn-delete'", $clientScript);
        $this->assertStringContainsString('NovaUI.confirm', $clientScript);

        $this->actingAs($admin)->get(route('minutes-of-meeting.index'))
            ->assertStatus(200)
            ->assertSee('id="novaAlertDialog"', false)
            ->assertSee('data-nova-page="mom-index"', false);

        $momScript = file_get_contents(resource_path('views/pages/minutes-of-meeting/scripts/index.blade.php')) ?: '';
        $this->assertStringContainsString("$('#momTimelineContainer').on('click', '.btn-delete'", $momScript);
        $this->assertStringContainsString('NovaUI.confirm', $momScript);

        $this->actingAs($admin)->get(route('manager-report'))
            ->assertStatus(200)
            ->assertSee('id="novaAlertDialog"', false)
            ->assertSee('data-nova-page="manager-report-index"', false);

        $managerReportScript = file_get_contents(resource_path('views/pages/manager-report/scripts/script.blade.php')) ?: '';
        $this->assertStringContainsString("$('#MomTable').on('click', '.btn-delete'", $managerReportScript);
        $this->assertStringContainsString('NovaUI.confirm', $managerReportScript);

        $this->actingAs($admin)->deleteJson(route('client.destroy', $clientA->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertDatabaseMissing('clients', ['id' => $clientA->id]);

        $this->actingAs($admin)->deleteJson(route('minutes-of-meeting.destroy', $mom1->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertDatabaseMissing('minutes_of_meetings', ['id' => $mom1->id]);

        $this->actingAs($admin)->deleteJson(route('minutes-of-meeting.destroy', $mom2->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertDatabaseMissing('minutes_of_meetings', ['id' => $mom2->id]);
    }
}
