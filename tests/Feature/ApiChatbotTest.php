<?php

namespace Tests\Feature;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => 'staff']);
        $this->otherUser = User::factory()->create(['role' => 'staff']);
    }

    private function makeConversation(User $owner, string $title, array $messages = []): ChatbotConversation
    {
        $conversation = ChatbotConversation::create([
            'user_id' => $owner->id,
            'title' => $title,
        ]);

        foreach ($messages as $index => $text) {
            ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'user_id' => $owner->id,
                'role' => $index % 2 === 0 ? 'user' : 'assistant',
                'content' => $text,
            ]);
        }

        return $conversation;
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/chatbot/conversations')->assertStatus(401);
        $this->getJson('/api/v1/chatbot/conversations/1')->assertStatus(401);
        $this->deleteJson('/api/v1/chatbot/conversations/1')->assertStatus(401);
        $this->deleteJson('/api/v1/chatbot/history')->assertStatus(401);
    }

    public function test_list_only_returns_own_conversations_with_pagination(): void
    {
        $mine = $this->makeConversation($this->user, 'Percakapan Saya', ['Halo', 'Hai juga']);
        $this->makeConversation($this->otherUser, 'Percakapan Orang Lain', ['Rahasia']);

        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/chatbot/conversations');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['data', 'current_page', 'per_page', 'total', 'last_page']])
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $mine->id)
            ->assertJsonPath('data.data.0.title', 'Percakapan Saya')
            ->assertJsonPath('data.data.0.messages_count', 2)
            ->assertJsonPath('data.data.0.initial', 'P');
    }

    public function test_list_caps_per_page_for_mobile(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->makeConversation($this->user, "Percakapan {$i}");
        }

        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/chatbot/conversations?per_page=2')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonPath('data.total', 3);

        $this->getJson('/api/v1/chatbot/conversations?per_page=500')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 50);

        $this->getJson('/api/v1/chatbot/conversations')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 20);
    }

    public function test_user_can_view_own_conversation_with_messages(): void
    {
        $conversation = $this->makeConversation($this->user, 'Tanya Proyek', ['Bagaimana progres?', 'Sudah 50%.']);

        Sanctum::actingAs($this->user);

        $this->getJson("/api/v1/chatbot/conversations/{$conversation->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.conversation.id', $conversation->id)
            ->assertJsonPath('data.messages.0.role', 'user')
            ->assertJsonPath('data.messages.0.text', 'Bagaimana progres?')
            ->assertJsonPath('data.messages.1.role', 'assistant')
            ->assertJsonPath('data.messages.1.text', 'Sudah 50%.');
    }

    public function test_user_cannot_view_other_users_conversation(): void
    {
        $others = $this->makeConversation($this->otherUser, 'Rahasia', ['Jangan dilihat']);

        Sanctum::actingAs($this->user);

        $this->getJson("/api/v1/chatbot/conversations/{$others->id}")
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_show_returns_404_for_missing_conversation(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/chatbot/conversations/999999')->assertStatus(404);
    }

    public function test_user_can_delete_own_conversation_and_its_messages(): void
    {
        $conversation = $this->makeConversation($this->user, 'Akan Dihapus', ['Satu', 'Dua']);

        Sanctum::actingAs($this->user);

        $this->deleteJson("/api/v1/chatbot/conversations/{$conversation->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Riwayat percakapan dihapus.');

        $this->assertDatabaseMissing('chatbot_conversations', ['id' => $conversation->id]);
        $this->assertDatabaseMissing('chatbot_messages', ['conversation_id' => $conversation->id]);
    }

    public function test_user_cannot_delete_other_users_conversation(): void
    {
        $others = $this->makeConversation($this->otherUser, 'Milik Orang', ['Isi']);

        Sanctum::actingAs($this->user);

        $this->deleteJson("/api/v1/chatbot/conversations/{$others->id}")
            ->assertStatus(404)
            ->assertJsonPath('status', false);

        $this->assertDatabaseHas('chatbot_conversations', ['id' => $others->id]);
        $this->assertDatabaseHas('chatbot_messages', ['conversation_id' => $others->id]);
    }

    public function test_delete_returns_404_for_missing_conversation(): void
    {
        Sanctum::actingAs($this->user);

        $this->deleteJson('/api/v1/chatbot/conversations/999999')->assertStatus(404);
    }

    public function test_clear_history_only_removes_own_data(): void
    {
        $this->makeConversation($this->user, 'Saya 1', ['Halo']);
        $this->makeConversation($this->user, 'Saya 2', ['Halo lagi']);
        $others = $this->makeConversation($this->otherUser, 'Orang Lain', ['Tetap ada']);

        Sanctum::actingAs($this->user);

        $this->deleteJson('/api/v1/chatbot/history')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Seluruh riwayat chat akun Anda telah dibersihkan.');

        $this->assertDatabaseMissing('chatbot_conversations', ['user_id' => $this->user->id]);
        $this->assertDatabaseMissing('chatbot_messages', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('chatbot_conversations', ['id' => $others->id]);
        $this->assertDatabaseHas('chatbot_messages', ['user_id' => $this->otherUser->id]);
    }

    public function test_web_chatbot_conversation_endpoints_keep_their_contract(): void
    {
        $conversation = $this->makeConversation($this->user, 'Web', ['Halo']);

        $this->actingAs($this->user)->getJson(route('chatbot.conversations.show', $conversation->id))
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('conversation.id', $conversation->id)
            ->assertJsonPath('messages.0.text', 'Halo');

        $this->actingAs($this->otherUser)->getJson(route('chatbot.conversations.show', $conversation->id))
            ->assertNotFound();

        $this->actingAs($this->otherUser)->deleteJson(route('chatbot.conversations.destroy', $conversation->id))
            ->assertNotFound();

        $this->actingAs($this->user)->deleteJson(route('chatbot.conversations.destroy', $conversation->id))
            ->assertStatus(200)
            ->assertJsonPath('message', 'Riwayat percakapan dihapus.');

        $this->assertDatabaseMissing('chatbot_conversations', ['id' => $conversation->id]);
    }
}
