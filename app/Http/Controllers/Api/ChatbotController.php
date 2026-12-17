<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chatbot\AskChatbotRequest;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly ChatbotService $chatbotService
    ) {}

    public function ask(AskChatbotRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->chatbotService->ask(
            (string) $validated['message'],
            $validated['history'] ?? [],
            $request->user()
        );

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }
}
