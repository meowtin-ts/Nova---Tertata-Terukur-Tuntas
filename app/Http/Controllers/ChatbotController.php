<?php

namespace App\Http\Controllers;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'Chatbot',
            'sub'  => 'Support AI',
        ];

        $user = Auth::user();
        $conversations = ChatbotConversation::where('user_id', $user->id)
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $requestedId = (int) $request->query('conversation_id', 0);
        $activeConversation = $requestedId > 0
            ? $conversations->firstWhere('id', $requestedId)
            : $conversations->first();

        $activeMessages = $activeConversation
            ? $activeConversation->messages()->get()
            : collect();

        return view('pages.chatbot.index', compact(
            'breadcrumb',
            'user',
            'conversations',
            'activeConversation',
            'activeMessages'
        ));
    }

    public function history()
    {
        $conversations = ChatbotConversation::where('user_id', Auth::id())
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($c) => $this->serializeConversation($c));

        return response()->json([
            'status' => true,
            'conversations' => $conversations,
        ]);
    }

    public function createConversation(Request $request)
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
            'conversation' => $this->serializeConversation($conversation),
        ]);
    }

    public function showConversation($id)
    {
        $conversation = ChatbotConversation::where('user_id', Auth::id())
            ->withCount('messages')
            ->with('messages')
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'conversation' => $this->serializeConversation($conversation),
            'messages' => $conversation->messages->map(fn ($m) => $this->serializeMessage($m))->values(),
        ]);
    }

    public function destroyConversation($id)
    {
        $userId = Auth::id();
        $conversation = ChatbotConversation::where('user_id', $userId)->findOrFail($id);

        DB::transaction(function () use ($conversation, $userId) {
            ChatbotMessage::where('conversation_id', $conversation->id)
                ->where('user_id', $userId)
                ->delete();
            $conversation->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Riwayat percakapan dihapus.',
        ]);
    }

    public function clearHistory()
    {
        $userId = Auth::id();

        DB::transaction(function () use ($userId) {
            ChatbotMessage::where('user_id', $userId)->delete();
            ChatbotConversation::where('user_id', $userId)->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Seluruh riwayat chat akun Anda telah dibersihkan.',
        ]);
    }

    public function ask(Request $request, ChatbotService $chatbot)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:4000',
            'conversation_id' => 'nullable|integer',
            'history' => 'nullable|array|max:20',
            'history.*.role' => 'nullable|string|in:user,assistant',
            'history.*.text' => 'nullable|string|max:4000',
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 4000 karakter.',
        ]);

        $user = Auth::user();
        $cleanMessage = trim((string) $validated['message']);
        $context = $this->buildUserContext($user);

        $conversation = null;
        if (!empty($validated['conversation_id'])) {
            $conversation = ChatbotConversation::where('user_id', $user->id)
                ->findOrFail($validated['conversation_id']);
        }

        $aiHistory = [];
        if ($conversation) {
            $aiHistory = $conversation->messages()
                ->reorder('id', 'desc')
                ->limit(10)
                ->get()
                ->reverse()
                ->map(fn ($m) => [
                    'role' => $m->role,
                    'text' => $m->content,
                ])
                ->values()
                ->all();
        }
        if (empty($aiHistory)) {
            $aiHistory = $validated['history'] ?? [];
        }

        $result = $chatbot->ask(
            $cleanMessage,
            $aiHistory,
            $user,
            $context
        );

        $titleFromPrompt = Str::limit(preg_replace('/\s+/', ' ', $cleanMessage), 70);
        if ($titleFromPrompt === '') {
            $titleFromPrompt = 'Percakapan Baru';
        }

        [$conversation, $userMessage, $assistantMessage] = DB::transaction(function () use ($conversation, $user, $cleanMessage, $result, $titleFromPrompt) {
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
                'meta' => [
                    'key_slot' => $result['key_slot'],
                    'model' => $result['model'],
                    'fallback' => $result['fallback'],
                    'attempts' => $result['attempts'],
                ],
            ]);

            $conversation->updated_at = now();
            $conversation->save();
            $conversation->loadCount('messages');

            return [$conversation, $userMsg, $assistantMsg];
        });

        return response()->json([
            'status' => true,
            'reply' => $result['reply'],
            'meta' => [
                'key_slot' => $result['key_slot'],
                'model' => $result['model'],
                'fallback' => $result['fallback'],
                'attempts' => $result['attempts'],
            ],
            'conversation' => $this->serializeConversation($conversation),
            'messages' => [
                'user' => $this->serializeMessage($userMessage),
                'assistant' => $this->serializeMessage($assistantMessage),
            ],
        ]);
    }

    private function serializeConversation(ChatbotConversation $c): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'messages_count' => (int) ($c->messages_count ?? 0),
            'updated_at' => $c->updated_at?->toIso8601String(),
            'updated_human' => $c->updated_at?->diffForHumans() ?? '',
        ];
    }

    private function serializeMessage(ChatbotMessage $m): array
    {
        return [
            'id' => $m->id,
            'role' => $m->role,
            'text' => $m->content,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    private function buildUserContext($user): array
    {
        if (!$user) {
            return ['projects' => 0, 'pending_tasks' => 0, 'moms' => 0];
        }

        if ($user->role === 'admin') {
            return [
                'projects' => Project::count(),
                'pending_tasks' => ProjectTask::where('status', '!=', 'completed')->count(),
                'moms' => MinutesOfMeeting::count(),
            ];
        }

        if ($user->role === 'manager') {
            $projects = Project::where('created_by', $user->id)->count();
            $pendingTasks = ProjectTask::whereHas('project', fn ($q) => $q->where('created_by', $user->id))
                ->where('status', '!=', 'completed')
                ->count();
            $moms = MinutesOfMeeting::where('created_by', $user->id)->count();

            return [
                'projects' => $projects,
                'pending_tasks' => $pendingTasks,
                'moms' => $moms,
            ];
        }

        return [
            'projects' => Project::whereHas('project_task', fn ($q) => $q->where('user_id', $user->id))->count(),
            'pending_tasks' => ProjectTask::where('user_id', $user->id)->where('status', '!=', 'completed')->count(),
            'moms' => MinutesOfMeeting::whereHas('project.project_task', fn ($q) => $q->where('user_id', $user->id))->count(),
        ];
    }
}
