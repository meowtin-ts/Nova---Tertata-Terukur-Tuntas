<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chatbot\AskChatbotRequest;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Services\ChatbotContextService;
use App\Services\ChatbotConversationService;
use App\Services\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function index(Request $request, ChatbotConversationService $conversationService, ChatbotContextService $contextService)
    {
        $user = Auth::user();
        $fromPath = $contextService->sanitizeFromPath($request->query('from'));
        $pageContext = $contextService->previewPageContext($user, $fromPath);

        $data = $conversationService->buildIndexData(
            $user,
            (int) $request->query('conversation_id', 0),
            $pageContext
        );
        $data['chatbotConfigJson'] = json_encode($data['chatbotInitPayload']);

        return view('pages.chatbot.index', $data);
    }

    public function history(ChatbotConversationService $conversationService)
    {
        $conversations = ChatbotConversation::where('user_id', Auth::id())
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($c) => $conversationService->serializeConversation($c));

        return response()->json([
            'status' => true,
            'conversations' => $conversations,
        ]);
    }

    public function createConversation(Request $request, ChatbotConversationService $conversationService)
    {
        $title = trim((string) $request->input('title', 'Percakapan Baru'));
        if ($title === '') {
            $title = 'Percakapan Baru';
        }

        $conversation = ChatbotConversation::create([
            'user_id' => Auth::id(),
            'title' => Str::limit($title, 150),
        ]);
        $conversation->messages_count = 0;

        return response()->json([
            'status' => true,
            'conversation' => $conversationService->serializeConversation($conversation),
        ]);
    }

    public function showConversation($id, ChatbotConversationService $conversationService)
    {
        $conversation = ChatbotConversation::where('user_id', Auth::id())
            ->withCount('messages')
            ->with('messages')
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'conversation' => $conversationService->serializeConversation($conversation),
            'messages' => $conversation->messages->map(fn ($m) => $conversationService->serializeMessage($m))->values(),
        ]);
    }

    public function destroyConversation($id, ChatbotConversationService $conversationService)
    {
        if (! $conversationService->deleteConversationForUser(Auth::user(), (int) $id)) {
            abort(404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Riwayat percakapan dihapus.',
        ]);
    }

    public function clearHistory(ChatbotConversationService $conversationService)
    {
        $conversationService->clearHistoryForUser(Auth::user());

        return response()->json([
            'status' => true,
            'message' => 'Seluruh riwayat chat akun Anda telah dibersihkan.',
        ]);
    }

    public function ask(AskChatbotRequest $request, ChatbotService $chatbot, ChatbotConversationService $conversationService)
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

        $payload = $conversationService->askAndPersist(
            Auth::user(),
            (string) $validated['message'],
            !empty($validated['conversation_id']) ? (int) $validated['conversation_id'] : null,
            $validated['history'] ?? [],
            $chatbot,
            $validated['page_context'] ?? [],
            $attachments !== [] ? array_slice($attachments, 0, 5) : null
        );

        return response()->json($payload);
    }
}
