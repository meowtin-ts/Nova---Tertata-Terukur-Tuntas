<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    private const CACHE_KEY_INDEX = 'nova_openrouter_active_key_index';

    /**
     * Send a prompt to the OpenRouter AI API using rotating API keys with automatic fallback.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{ok: bool, reply: string, key_slot: int|null, model: string, fallback: bool, attempts: int}
     */
    public function ask(string $message, array $history = [], ?User $user = null, array $contextSummary = []): array
    {
        $keys = array_values(array_filter(config('services.openrouter.keys', [])));
        $primaryModel = (string) config('services.openrouter.model', 'openrouter/free');
        $fallbackModels = array_values(array_filter((array) config('services.openrouter.fallback_models', [])));
        $endpoint = (string) config('services.openrouter.endpoint', 'https://openrouter.ai/api/v1/chat/completions');
        $siteUrl = (string) config('services.openrouter.site_url', config('app.url', 'http://localhost'));
        $appName = (string) config('services.openrouter.app_name', config('app.name', 'Nova'));

        if (empty($keys)) {
            return [
                'ok' => false,
                'reply' => $this->buildFallbackReply($message, $user, $contextSummary),
                'key_slot' => null,
                'model' => $primaryModel,
                'fallback' => true,
                'attempts' => 0,
            ];
        }

        $keyCount = count($keys);
        $startIdx = (int) Cache::get(self::CACHE_KEY_INDEX, 0) % $keyCount;
        $systemText = $this->buildSystemInstruction($user, $contextSummary);
        $messages = $this->buildMessages($systemText, $history, $message);
        $models = array_values(array_unique(array_filter(array_merge([$primaryModel], $fallbackModels))));

        $attempts = 0;

        for ($offset = 0; $offset < $keyCount; $offset++) {
            $idx = ($startIdx + $offset) % $keyCount;
            $apiKey = $keys[$idx];

            foreach ($models as $model) {
                $attempts++;

                try {
                    $response = Http::timeout(25)
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $apiKey,
                            'Content-Type' => 'application/json',
                            'HTTP-Referer' => $siteUrl,
                            'X-OpenRouter-Title' => $appName,
                        ])
                        ->post($endpoint, [
                            'model' => $model,
                            'messages' => $messages,
                            'temperature' => 0.65,
                            'max_tokens' => 1024,
                        ]);

                    if ($response->successful()) {
                        $text = $this->extractReplyText($response->json());
                        if ($text !== '') {
                            Cache::put(self::CACHE_KEY_INDEX, ($idx + 1) % $keyCount, now()->addHours(6));

                            return [
                                'ok' => true,
                                'reply' => $text,
                                'key_slot' => $idx + 1,
                                'model' => (string) data_get($response->json(), 'model', $model),
                                'fallback' => false,
                                'attempts' => $attempts,
                            ];
                        }
                    }

                    Log::warning('Chatbot OpenRouter key attempt failed', [
                        'key_slot' => $idx + 1,
                        'model' => $model,
                        'status' => $response->status(),
                    ]);

                    // If quota/credit/auth/rate-limit error, rotate immediately to the next API key
                    if (in_array($response->status(), [401, 402, 403, 429], true)) {
                        break;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Chatbot OpenRouter request exception', [
                        'key_slot' => $idx + 1,
                        'model' => $model,
                        'error' => $e->getMessage(),
                    ]);
                    break;
                }
            }
        }

        // Advance rotation index even on full failure so next request starts cleanly on the next key
        Cache::put(self::CACHE_KEY_INDEX, ($startIdx + 1) % $keyCount, now()->addHours(6));

        return [
            'ok' => false,
            'reply' => $this->buildFallbackReply($message, $user, $contextSummary),
            'key_slot' => null,
            'model' => $primaryModel,
            'fallback' => true,
            'attempts' => $attempts,
        ];
    }

    private function extractReplyText(mixed $payload): string
    {
        $content = data_get($payload, 'choices.0.message.content');
        if (is_array($content)) {
            $content = collect($content)
                ->map(fn ($part) => is_string($part) ? $part : (string) ($part['text'] ?? ''))
                ->implode('');
        }

        return is_string($content) ? trim($content) : '';
    }

    private function buildSystemInstruction(?User $user, array $contextSummary): string
    {
        $name = $user?->name ?? 'Pengguna';
        $role = strtoupper((string) ($user?->role ?? 'staff'));
        $projects = $contextSummary['projects'] ?? 0;
        $tasks = $contextSummary['pending_tasks'] ?? 0;
        $moms = $contextSummary['moms'] ?? 0;

        return "Anda adalah Nova AI Support Assistant di platform manajemen proyek Nova Workspace. "
            . "Pengguna saat ini adalah {$name} (Role: {$role}). "
            . "Ringkasan workspace pengguna: {$projects} proyek terkait, {$tasks} tugas aktif/tertunda, {$moms} Minutes of Meeting. "
            . "Jawablah dengan Bahasa Indonesia yang ramah, ringkas, terstruktur, dan akurat sesuai konteks manajemen proyek, klien, MoM, dan alur kerja Nova.";
    }

    private function buildMessages(string $systemText, array $history, string $message): array
    {
        $messages = [
            ['role' => 'system', 'content' => $systemText],
        ];

        foreach (array_slice($history, -10) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $role = ($turn['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $messages[] = [
                'role' => $role,
                'content' => $text,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $message,
        ];

        return $messages;
    }

    private function buildFallbackReply(string $message, ?User $user, array $contextSummary): string
    {
        $name = $user?->name ?? 'Rekan Nova';
        $role = ucfirst((string) ($user?->role ?? 'staff'));
        $projects = (int) ($contextSummary['projects'] ?? 0);
        $tasks = (int) ($contextSummary['pending_tasks'] ?? 0);
        $moms = (int) ($contextSummary['moms'] ?? 0);

        return "Halo {$name} ({$role})! Layanan asisten AI sedang mengalami gangguan koneksi sementara.\n\n"
            . "Namun berikut ringkasan data Nova Anda saat ini:\n"
            . "• **Proyek Terkait:** {$projects} proyek\n"
            . "• **Tugas Belum Selesai:** {$tasks} tugas\n"
            . "• **Minutes of Meeting:** {$moms} catatan\n\n"
            . "Anda dapat membuka menu **Project**, **Minutes of Meeting**, atau **Target Proyek** di Dashboard untuk mengelola pekerjaan secara langsung. Silakan kirim ulang pertanyaan Anda beberapa saat lagi.";
    }
}
