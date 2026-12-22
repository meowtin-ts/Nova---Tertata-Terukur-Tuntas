<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chatbot\AskChatbotRequest;
use App\Services\ChatbotConversationService;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly ChatbotService $chatbotService,
        private readonly ChatbotConversationService $conversationService
    ) {}

    public function ask(AskChatbotRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $attachments = [];
        $single = $request->file('attachment');
        if ($single) {
            $attachments[] = $single;
        }

        $multiple = $request->file('attachments');
        if (is_array($multiple)) {
            foreach ($multiple as $file) {
                if ($file) {
                    $attachments[] = $file;
                }
            }
        } elseif ($multiple) {
            $attachments[] = $multiple;
        }

        $payload = $this->conversationService->askAndPersist(
            $request->user(),
            (string) $validated['message'],
            ! empty($validated['conversation_id']) ? (int) $validated['conversation_id'] : null,
            $validated['history'] ?? [],
            $this->chatbotService,
            $validated['page_context'] ?? [],
            $attachments !== [] ? array_slice($attachments, 0, 5) : null
        );

        return response()->json($payload);
    }

    /**
     * POST /api/v1/chatbot/conversations
     */
    public function createConversation(Request $request): JsonResponse
    {
        $title = trim((string) $request->input('title', 'Percakapan Baru'));
        $conversation = $this->conversationService->createConversation(
            $request->user(),
            $title !== '' ? $title : 'Percakapan Baru'
        );
        $conversation->messages_count = 0;

        return response()->json([
            'status' => true,
            'conversation' => $this->conversationService->serializeConversation($conversation),
        ], 201);
    }

    /**
     * GET /api/v1/chatbot/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        $conversations = $this->conversationService->paginateConversations(
            $request->user(),
            (int) $request->input('per_page', 20)
        );

        return response()->json([
            'status' => true,
            'message' => 'Daftar percakapan berhasil diambil.',
            'data' => $conversations,
        ]);
    }

    /**
     * GET /api/v1/chatbot/conversations/{id}
     */
    public function showConversation(Request $request, int $id): JsonResponse
    {
        $conversation = $this->conversationService->findConversationForUser($request->user(), $id);

        if (! $conversation) {
            return response()->json([
                'status' => false,
                'message' => 'Percakapan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail percakapan berhasil diambil.',
            'data' => [
                'conversation' => $this->conversationService->serializeConversation($conversation),
                'messages' => $conversation->messages
                    ->map(fn ($m) => $this->conversationService->serializeMessage($m))
                    ->values(),
            ],
        ]);
    }

    /**
     * DELETE /api/v1/chatbot/conversations/{id}
     */
    public function destroyConversation(Request $request, int $id): JsonResponse
    {
        if (! $this->conversationService->deleteConversationForUser($request->user(), $id)) {
            return response()->json([
                'status' => false,
                'message' => 'Percakapan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Riwayat percakapan dihapus.',
        ]);
    }

    /**
     * DELETE /api/v1/chatbot/history
     */
    public function clearHistory(Request $request): JsonResponse
    {
        $this->conversationService->clearHistoryForUser($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Seluruh riwayat chat akun Anda telah dibersihkan.',
        ]);
    }
}
