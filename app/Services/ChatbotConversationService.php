<?php

namespace App\Services;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manages chatbot conversation history, user workspace context, and AI prompt persistence.
 */
class ChatbotConversationService
{
    public function buildIndexData(User $user, int $requestedConversationId, array $pageContext = []): array
    {
        $conversations = ChatbotConversation::where('user_id', $user->id)
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $activeConversation = $requestedConversationId > 0
            ? $conversations->firstWhere('id', $requestedConversationId)
            : $conversations->first();

        $activeMessages = $activeConversation
            ? $activeConversation->messages()->get()
            : collect();

        $serializedConversations = $conversations->map(fn ($c) => $this->serializeConversation($c))->values()->all();
        $serializedMessages = $activeMessages->map(fn ($m) => $this->serializeMessage($m))->values()->all();

        $roleKey = in_array($user->role, ['admin', 'manager', 'staff'], true) ? $user->role : 'staff';
        $rolePromptSamples = [
            'admin' => [
                'Bagaimana cara mengelola akun di User Management dan mengatur akses Manager vs Staff?',
                'Jelaskan alur membuat Client lalu menghubungkannya ke Project baru dan MoM.',
                'Bagaimana cara membaca metrik di Manager Report dan mengubah preferensi tema di Pengaturan?',
            ],
            'manager' => [
                'Bagaimana cara memantau progres project, MoM, dan beban kerja anggota tim saya?',
                'Jelaskan alur mengirim Manager Report ke Admin dan menindaklanjuti tugas tim.',
                'Bagaimana cara membuat MoM lalu memantau deadline client task dan developer task?',
            ],
            'staff' => [
                'Bagaimana cara memperbarui status tugas saya di halaman Detail Project?',
                'Di mana saya bisa melihat daftar MoM dan mengunduh lampiran atau PDF meeting?',
                'Bagaimana cara memperbarui foto profil, banner, dan preferensi bahasa di Nova?',
            ],
        ];

        $chatbotInitPayload = [
            'askUrl' => route('chatbot.ask'),
            'historyUrl' => route('chatbot.history'),
            'newConversationUrl' => route('chatbot.conversations.store'),
            'conversationBaseUrl' => url('/support/chatbot/conversations'),
            'clearHistoryUrl' => route('chatbot.history.clear'),
            'csrf' => csrf_token(),
            'userName' => $user->name,
            'activeConversationId' => $activeConversation?->id,
            'conversations' => $serializedConversations,
            'activeMessages' => $serializedMessages,
            'pageContext' => $pageContext,
        ];

        return [
            'breadcrumb' => ['main' => 'Chatbot', 'sub' => 'Support AI'],
            'user' => $user,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'activeMessages' => $activeMessages,
            'serializedConversations' => $serializedConversations,
            'serializedMessages' => $serializedMessages,
            'promptSamples' => $rolePromptSamples[$roleKey],
            'chatbotInitPayload' => $chatbotInitPayload,
        ];
    }

    public function askAndPersist(
        User $user,
        string $rawMessage,
        ?int $conversationId,
        array $fallbackHistory,
        ChatbotService $chatbot,
        array $pageContextInput = [],
        ?UploadedFile $attachment = null,
        ?ChatbotContextService $contextService = null
    ): array {
        $cleanMessage = trim($rawMessage);
        $contextService ??= app(ChatbotContextService::class);
        $context = $contextService->buildContext($user, $pageContextInput, $attachment);

        $conversation = $conversationId
            ? ChatbotConversation::where('user_id', $user->id)->findOrFail($conversationId)
            : null;

        $aiHistory = [];
        if ($conversation) {
            $aiHistory = $conversation->messages()
                ->reorder('id', 'desc')
                ->limit(10)
                ->get()
                ->reverse()
                ->map(fn ($m) => ['role' => $m->role, 'text' => $m->content])
                ->values()
                ->all();
        }
        if (empty($aiHistory)) {
            $aiHistory = $fallbackHistory;
        }

        $result = $chatbot->ask($cleanMessage, $aiHistory, $user, $context);

        $titleFromPrompt = Str::limit(preg_replace('/\s+/', ' ', $cleanMessage), 70) ?: 'Percakapan Baru';

        [$conversation, $userMessage, $assistantMessage] = DB::transaction(function () use ($conversation, $user, $cleanMessage, $result, $titleFromPrompt, $context) {
            if (!$conversation) {
                $conversation = ChatbotConversation::create([
                    'user_id' => $user->id,
                    'title' => $titleFromPrompt,
                ]);
            } elseif ($conversation->title === 'Percakapan Baru') {
                $conversation->title = $titleFromPrompt;
            }

            $userMsg = ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'role' => 'user',
                'content' => $cleanMessage,
            ]);

            $assistantMsg = ChatbotMessage::create([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'role' => 'assistant',
                'content' => $result['reply'],
                'meta' => $this->buildResultMeta($result, $context),
            ]);

            $conversation->updated_at = now();
            $conversation->save();
            $conversation->loadCount('messages');

            return [$conversation, $userMsg, $assistantMsg];
        });

        return [
            'status' => true,
            'reply' => $result['reply'],
            'meta' => $this->buildResultMeta($result, $context),
            'conversation' => $this->serializeConversation($conversation),
            'messages' => [
                'user' => $this->serializeMessage($userMessage),
                'assistant' => $this->serializeMessage($assistantMessage),
            ],
        ];
    }

    public function serializeConversation(ChatbotConversation $c): array
    {
        $title = (string) ($c->title ?? '');

        return [
            'id' => $c->id,
            'title' => $c->title,
            'initial' => mb_strtoupper(mb_substr($title !== '' ? $title : 'P', 0, 1)),
            'messages_count' => (int) ($c->messages_count ?? 0),
            'updated_at' => $c->updated_at?->toIso8601String(),
            'updated_human' => $c->updated_at?->diffForHumans() ?? '',
        ];
    }

    public function serializeMessage(ChatbotMessage $m): array
    {
        return [
            'id' => $m->id,
            'role' => $m->role,
            'text' => $m->content,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    private function buildResultMeta(array $result, array $context): array
    {
        return [
            'key_slot' => $result['key_slot'] ?? null,
            'provider' => $result['provider'] ?? null,
            'model' => $result['model'] ?? '-',
            'fallback' => (bool) ($result['fallback'] ?? false),
            'attempts' => $result['attempts'] ?? 0,
            'error_reason' => $result['error_reason'] ?? null,
            'document_errors' => array_slice((array) ($context['document_errors'] ?? []), 0, 5),
            'documents' => array_map(fn ($d) => [
                'name' => $d['name'] ?? 'dokumen',
                'chars' => $d['chars'] ?? 0,
                'source' => $d['source'] ?? 'upload',
            ], array_slice((array) ($context['documents'] ?? []), 0, 5)),
        ];
    }
}
