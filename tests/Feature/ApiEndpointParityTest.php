<?php

namespace Tests\Feature;

use App\Models\ChatbotConversation;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tes endpoint API yang ditambahkan untuk paritas dengan web:
 * - chatbot ask menyimpan riwayat + POST /chatbot/conversations
 * - DELETE /project-tasks/{id}
 * - filter daftar project dan MoM
 * - GET /users/options
 */
class ApiEndpointParityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $manager;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'manager', 'name' => 'A Admin']);
        $this->manager = User::factory()->create(['role' => 'manager', 'name' => 'B Manager']);
        $this->staff = User::factory()->create([
            'role' => 'staff',
            'name' => 'C Staff',
            'manager_id' => $this->manager->id,
        ]);
    }

    private function mockChatbotReply(string $reply = 'Halo dari AI'): void
    {
        $this->mock(ChatbotService::class, function ($mock) use ($reply) {
            $mock->shouldReceive('ask')->andReturn([
                'ok' => true,
                'reply' => $reply,
                'provider' => 'gemini',
                'key_slot' => 1,
                'model' => 'gemini-test',
                'fallback' => false,
                'attempts' => 1,
                'error_reason' => null,
            ]);
        });
    }

    public function test_chatbot_ask_persists_conversation_and_messages(): void
    {
        $this->mockChatbotReply('Progres proyek 50%.');
        Sanctum::actingAs($this->staff);

        $response = $this->postJson('/api/v1/chatbot/ask', [
            'message' => 'Bagaimana progres proyek?',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('reply', 'Progres proyek 50%.')
            ->assertJsonPath('messages.user.role', 'user')
            ->assertJsonPath('messages.user.text', 'Bagaimana progres proyek?')
            ->assertJsonPath('messages.assistant.role', 'assistant')
            ->assertJsonPath('messages.assistant.text', 'Progres proyek 50%.');

        $conversationId = $response->json('conversation.id');
        $this->assertNotNull($conversationId);
        $this->assertDatabaseHas('chatbot_conversations', [
            'id' => $conversationId,
            'user_id' => $this->staff->id,
            'title' => 'Bagaimana progres proyek?',
        ]);
        $this->assertDatabaseHas('chatbot_messages', [
            'conversation_id' => $conversationId,
            'role' => 'user',
            'content' => 'Bagaimana progres proyek?',
        ]);
        $this->assertDatabaseHas('chatbot_messages', [
            'conversation_id' => $conversationId,
            'role' => 'assistant',
            'content' => 'Progres proyek 50%.',
        ]);
    }

    public function test_chatbot_ask_continues_existing_conversation(): void
    {
        $conversation = ChatbotConversation::create([
            'user_id' => $this->staff->id,
            'title' => 'Percakapan Lama',
        ]);

        $this->mockChatbotReply('Lanjutan jawaban.');
        Sanctum::actingAs($this->staff);

        $this->postJson('/api/v1/chatbot/ask', [
            'message' => 'Lanjutkan',
            'conversation_id' => $conversation->id,
            'page_context' => ['path' => '/projects', 'module' => 'projects', 'label' => 'Projects'],
        ])->assertStatus(200)
            ->assertJsonPath('conversation.id', $conversation->id)
            ->assertJsonPath('messages.assistant.text', 'Lanjutan jawaban.');

        $this->assertSame(2, $conversation->messages()->count());
        $this->assertDatabaseCount('chatbot_conversations', 1);
    }

    public function test_chatbot_ask_cannot_use_other_users_conversation(): void
    {
        $other = User::factory()->create(['role' => 'staff']);
        $conversation = ChatbotConversation::create([
            'user_id' => $other->id,
            'title' => 'Milik Orang Lain',
        ]);

        $this->mockChatbotReply();
        Sanctum::actingAs($this->staff);

        $this->postJson('/api/v1/chatbot/ask', [
            'message' => 'Halo',
            'conversation_id' => $conversation->id,
        ])->assertStatus(404);

        $this->assertDatabaseMissing('chatbot_messages', ['conversation_id' => $conversation->id]);
    }

    public function test_chatbot_create_conversation_endpoint(): void
    {
        $this->postJson('/api/v1/chatbot/conversations', [
            'title' => 'Tanpa Login',
        ])->assertStatus(401);

        Sanctum::actingAs($this->staff);

        $this->postJson('/api/v1/chatbot/conversations', [
            'title' => 'Rapat Mingguan',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('conversation.title', 'Rapat Mingguan')
            ->assertJsonPath('conversation.messages_count', 0);

        $this->assertDatabaseHas('chatbot_conversations', [
            'user_id' => $this->staff->id,
            'title' => 'Rapat Mingguan',
        ]);

        $this->postJson('/api/v1/chatbot/conversations', [])
            ->assertStatus(201)
            ->assertJsonPath('conversation.title', 'Percakapan Baru');
    }

    public function test_delete_project_task_roles(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $this->manager->id,
        ]);
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'user_id' => $this->staff->id,
            'updated_by' => $this->manager->id,
        ]);

        $this->deleteJson('/api/v1/project-tasks/1')->assertStatus(401);

        Sanctum::actingAs($this->staff);
        $this->deleteJson("/api/v1/project-tasks/{$task->id}")
            ->assertStatus(403)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('project_tasks', ['id' => $task->id]);

        Sanctum::actingAs($this->manager);
        $this->deleteJson("/api/v1/project-tasks/{$task->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Tugas berhasil dihapus.');
        $this->assertDatabaseMissing('project_tasks', ['id' => $task->id]);

        Sanctum::actingAs($this->admin);
        $this->deleteJson("/api/v1/project-tasks/{$task->id}")->assertStatus(404);
    }

    public function test_project_index_supports_search_filters_and_per_page(): void
    {
        $clientA = Client::factory()->create(['client_name' => 'PT Alpha']);
        $clientB = Client::factory()->create(['client_name' => 'PT Beta']);

        Project::factory()->create([
            'project_name' => 'Website Company Profile',
            'client_id' => $clientA->id,
            'status' => 'running',
            'phase' => 'pra',
            'created_by' => $this->admin->id,
            'created_at' => '2026-01-10 09:00:00',
        ]);
        Project::factory()->create([
            'project_name' => 'Aplikasi Kasir',
            'client_id' => $clientB->id,
            'status' => 'completed',
            'phase' => 'pasca',
            'created_by' => $this->admin->id,
            'created_at' => '2026-02-15 09:00:00',
        ]);
        Project::factory()->create([
            'project_name' => 'Website Portal',
            'client_id' => $clientA->id,
            'status' => 'running',
            'phase' => 'pasca',
            'created_by' => $this->admin->id,
            'created_at' => '2026-03-20 09:00:00',
        ]);

        Sanctum::actingAs($this->admin);

        $search = $this->getJson('/api/v1/projects?search=Website')->assertStatus(200);
        $this->assertSame(2, $search->json('data.total'));

        $filtered = $this->getJson('/api/v1/projects?status=running&phase=pasca')->assertStatus(200);
        $this->assertSame(1, $filtered->json('data.total'));
        $this->assertSame('Website Portal', $filtered->json('data.data.0.project_name'));

        $byClient = $this->getJson("/api/v1/projects?client_id={$clientA->id}")->assertStatus(200);
        $this->assertSame(2, $byClient->json('data.total'));

        $byDate = $this->getJson('/api/v1/projects?date_range=2026-02-01 to 2026-02-28')->assertStatus(200);
        $this->assertSame(1, $byDate->json('data.total'));
        $this->assertSame('Aplikasi Kasir', $byDate->json('data.data.0.project_name'));

        $paged = $this->getJson('/api/v1/projects?per_page=2&sort_dir=asc')->assertStatus(200);
        $this->assertSame(2, $paged->json('data.per_page'));
        $this->assertSame(3, $paged->json('data.total'));
        $this->assertCount(2, $paged->json('data.data'));
        $this->assertSame('Website Company Profile', $paged->json('data.data.0.project_name'));

        $capped = $this->getJson('/api/v1/projects?per_page=500')->assertStatus(200);
        $this->assertSame(100, $capped->json('data.per_page'));
    }

    public function test_minutes_of_meeting_index_supports_search_filters_and_per_page(): void
    {
        $client = Client::factory()->create();
        $projectA = Project::factory()->create([
            'project_name' => 'Project Satu',
            'client_id' => $client->id,
            'created_by' => $this->admin->id,
        ]);
        $projectB = Project::factory()->create([
            'project_name' => 'Project Dua',
            'client_id' => $client->id,
            'created_by' => $this->admin->id,
        ]);

        MinutesOfMeeting::factory()->create([
            'project_id' => $projectA->id,
            'topic' => 'Kickoff Proyek',
            'category' => 'internal',
            'meeting_date' => '2026-01-10',
            'meeting_time' => '09:00',
            'created_by' => $this->admin->id,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $projectB->id,
            'topic' => 'Evaluasi Tengah',
            'category' => 'klien',
            'meeting_date' => '2026-02-10',
            'meeting_time' => '10:00',
            'created_by' => $this->admin->id,
        ]);
        MinutesOfMeeting::factory()->create([
            'project_id' => $projectA->id,
            'topic' => 'Kickoff Tahap Dua',
            'category' => 'klien',
            'meeting_date' => '2026-03-10',
            'meeting_time' => '11:00',
            'created_by' => $this->admin->id,
        ]);

        Sanctum::actingAs($this->admin);

        $search = $this->getJson('/api/v1/minutes-of-meeting?search=Kickoff')->assertStatus(200);
        $this->assertSame(2, $search->json('data.total'));

        $byProject = $this->getJson("/api/v1/minutes-of-meeting?project_id={$projectB->id}")->assertStatus(200);
        $this->assertSame(1, $byProject->json('data.total'));
        $this->assertSame('Evaluasi Tengah', $byProject->json('data.data.0.topic'));

        $byCategory = $this->getJson('/api/v1/minutes-of-meeting?category=klien')->assertStatus(200);
        $this->assertSame(2, $byCategory->json('data.total'));

        $allCategory = $this->getJson('/api/v1/minutes-of-meeting?category=all')->assertStatus(200);
        $this->assertSame(3, $allCategory->json('data.total'));

        $byDate = $this->getJson('/api/v1/minutes-of-meeting?date_range=2026-02-01 to 2026-02-28')->assertStatus(200);
        $this->assertSame(1, $byDate->json('data.total'));
        $this->assertSame('Evaluasi Tengah', $byDate->json('data.data.0.topic'));

        $paged = $this->getJson('/api/v1/minutes-of-meeting?per_page=2&sort_dir=asc')->assertStatus(200);
        $this->assertSame(2, $paged->json('data.per_page'));
        $this->assertSame(3, $paged->json('data.total'));
        $this->assertCount(2, $paged->json('data.data'));
        $this->assertSame('Kickoff Proyek', $paged->json('data.data.0.topic'));
    }

    public function test_users_options_accessible_for_all_roles(): void
    {
        $this->getJson('/api/v1/users/options')->assertStatus(401);

        Sanctum::actingAs($this->staff);

        $response = $this->getJson('/api/v1/users/options');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => [['id', 'name', 'role']]]);

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertSame(['A Admin', 'B Manager', 'C Staff'], $names);

        $first = $response->json('data.0');
        $this->assertSame(['id', 'name', 'role', 'category'], array_keys($first));
    }
}
