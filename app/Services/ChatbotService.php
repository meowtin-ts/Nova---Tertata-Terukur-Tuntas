<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    private const CACHE_KEY_INDEX = 'nova_gemini_active_key_index';

    /**
     * Send a prompt to the Gemini AI API using rotating API keys with automatic fallback.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{ok: bool, reply: string, key_slot: int|null, model: string, fallback: bool, attempts: int}
     */
    public function ask(string $message, array $history = [], ?User $user = null, array $contextSummary = []): array
    {
        $keys = array_values(array_filter(config('services.gemini.keys', [])));
        $primaryModel = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $endpointBase = rtrim((string) config('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');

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
        $contents = $this->buildContents($history, $message);
        $models = array_values(array_unique([$primaryModel, 'gemini-2.0-flash']));

        $attempts = 0;

        for ($offset = 0; $offset < $keyCount; $offset++) {
            $idx = ($startIdx + $offset) % $keyCount;
            $apiKey = $keys[$idx];

            foreach ($models as $model) {
                $attempts++;
                $url = "{$endpointBase}/{$model}:generateContent";

                try {
                    $response = Http::timeout(20)
                        ->withHeaders([
                            'x-goog-api-key' => $apiKey,
                            'Content-Type' => 'application/json',
                        ])
                        ->post($url, [
                            'system_instruction' => [
                                'parts' => [['text' => $systemText]],
                            ],
                            'contents' => $contents,
                            'generationConfig' => [
                                'temperature' => 0.65,
                                'maxOutputTokens' => 1024,
                            ],
                        ]);

                    if ($response->successful()) {
                        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                        if (is_string($text) && trim($text) !== '') {
                            Cache::put(self::CACHE_KEY_INDEX, ($idx + 1) % $keyCount, now()->addHours(6));

                            return [
                                'ok' => true,
                                'reply' => trim($text),
                                'key_slot' => $idx + 1,
                                'model' => $model,
                                'fallback' => false,
                                'attempts' => $attempts,
                            ];
                        }
                    }

                    Log::warning('Chatbot Gemini key attempt failed', [
                        'key_slot' => $idx + 1,
                        'model' => $model,
                        'status' => $response->status(),
                    ]);

                    // If quota/auth/rate-limit error, skip trying secondary model with same failing key
                    if (in_array($response->status(), [401, 403, 429], true)) {
                        break;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Chatbot Gemini request exception', [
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

    private function buildContents(array $history, string $message): array
    {
        $contents = [];

        foreach (array_slice($history, -10) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $role = ($turn['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => $text]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $message]],
        ];

        return $contents;
    }

    private function buildFallbackReply(string $message, ?User $user, array $contextSummary): string
    {
        $name = $user?->name ?? 'Rekan Nova';
        $role = ucfirst((string) ($user?->role ?? 'staff'));
        $projects = (int) ($contextSummary['projects'] ?? 0);
        $tasks = (int) ($contextSummary['pending_tasks'] ?? 0);
        $moms = (int) ($contextSummary['moms'] ?? 0);

        return "Halo {$name} ({$role})! Layanan AI eksternal sedang mengalami kendala koneksi atau batas kuota pada seluruh API key cadangan.\n\n"
            . "Namun berikut ringkasan data Nova Anda saat ini:\n"
            . "• **Proyek Terkait:** {$projects} proyek\n"
            . "• **Tugas Belum Selesai:** {$tasks} tugas\n"
            . "• **Minutes of Meeting:** {$moms} catatan\n\n"
            . "Anda dapat membuka menu **Project**, **Minutes of Meeting**, atau **Target Proyek** di Dashboard untuk mengelola pekerjaan secara langsung. Silakan kirim ulang pertanyaan Anda beberapa saat lagi.";
    }
}
