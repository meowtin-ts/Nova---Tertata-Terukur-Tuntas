<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    private const CACHE_KEY_OPENROUTER = 'nova_openrouter_active_key_index';
    private const CACHE_KEY_GEMINI = 'nova_gemini_active_key_index';

    /**
     * Send a prompt to configured AI providers (3 Gemini keys + 2 OpenRouter keys)
     * with automatic key rotation, model fallback, and request deadline.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{ok: bool, reply: string, provider: string|null, key_slot: int|null, model: string, fallback: bool, attempts: int, error_reason: string|null}
     */
    public function ask(string $message, array $history = [], ?User $user = null, array $contextSummary = []): array
    {
        $providers = $this->providerConfigs();
        $configuredProviders = array_values(array_filter($providers, fn ($p) => !empty($p['keys'])));
        $systemText = $this->buildSystemInstruction($user, $contextSummary);
        $attempts = 0;
        $errors = [];

        if ($configuredProviders === []) {
            Log::error('Chatbot AI request skipped: no API keys configured', [
                'hint' => 'Set GEMINI_API_KEY_1..3 and/or OPENROUTER_API_KEY_1..2 in the environment.',
            ]);

            return $this->failureResult($message, $user, $contextSummary, 'unconfigured', $attempts, $errors);
        }

        $deadline = microtime(true) + max(15, (int) config('services.ai.total_timeout', 45));

        foreach ($configuredProviders as $provider) {
            $keyCount = count($provider['keys']);
            $startIdx = (int) Cache::get($provider['cache_key'], 0) % $keyCount;
            $stopAll = false;

            for ($offset = 0; $offset < $keyCount; $offset++) {
                if (microtime(true) >= $deadline) {
                    $errors[] = $provider['name'] . ': batas waktu total permintaan habis';
                    $stopAll = true;
                    break;
                }

                $idx = ($startIdx + $offset) % $keyCount;
                $apiKey = $provider['keys'][$idx];

                foreach ($provider['models'] as $model) {
                    $remaining = (int) floor($deadline - microtime(true));
                    if ($remaining < 2) {
                        $errors[] = $provider['name'] . ': batas waktu total permintaan habis';
                        $stopAll = true;
                        break;
                    }

                    $attempts++;
                    $timeout = min(20, max(5, $remaining));
                    $status = null;
                    $detail = '';

                    try {
                        $response = $provider['name'] === 'gemini'
                            ? $this->requestGemini($apiKey, $model, $systemText, $history, $message, $timeout)
                            : $this->requestOpenRouter($provider, $apiKey, $model, $systemText, $history, $message, $timeout);

                        $status = $response->status();

                        if ($response->successful()) {
                            $text = $provider['name'] === 'gemini'
                                ? $this->extractGeminiText($response->json())
                                : $this->extractReplyText($response->json());

                            if ($text !== '') {
                                Cache::put($provider['cache_key'], ($idx + 1) % $keyCount, now()->addHours(6));

                                return [
                                    'ok' => true,
                                    'reply' => $text,
                                    'provider' => $provider['name'],
                                    'key_slot' => $idx + 1,
                                    'model' => (string) (data_get($response->json(), 'model') ?: $model),
                                    'fallback' => false,
                                    'attempts' => $attempts,
                                    'error_reason' => null,
                                ];
                            }

                            $detail = $provider['name'] === 'gemini'
                                ? 'respons kosong/terblokir (' . (string) data_get($response->json(), 'promptFeedback.blockReason', data_get($response->json(), 'candidates.0.finishReason', 'no candidates')) . ')'
                                : 'respons kosong';
                            $errors[] = "{$provider['name']} key #" . ($idx + 1) . " model {$model}: {$detail}";
                        } else {
                            $detail = $this->shortError($response->body(), $response->json());
                            $errors[] = "{$provider['name']} key #" . ($idx + 1) . " model {$model}: HTTP {$status}" . ($detail !== '' ? " ({$detail})" : '');
                        }

                        Log::warning('Chatbot AI attempt failed', [
                            'provider' => $provider['name'],
                            'key_slot' => $idx + 1,
                            'model' => $model,
                            'status' => $status,
                            'detail' => $detail,
                        ]);

                        // Auth / quota / rate-limit is specific to this key: rotate to the next key.
                        if (in_array($status, [401, 402, 403, 429], true)) {
                            break;
                        }
                    } catch (\Throwable $e) {
                        $detail = $this->redactSecrets($e->getMessage());
                        $errors[] = "{$provider['name']} key #" . ($idx + 1) . " model {$model}: {$detail}";

                        Log::warning('Chatbot AI request exception', [
                            'provider' => $provider['name'],
                            'key_slot' => $idx + 1,
                            'model' => $model,
                            'error' => $detail,
                        ]);

                        // Connection/SSL/timeout errors: move on to the next key/provider.
                        break;
                    }
                }

                if ($stopAll) {
                    break;
                }
            }

            // Advance the rotation index even on full failure so the next request starts cleanly.
            Cache::put($provider['cache_key'], ($startIdx + 1) % $keyCount, now()->addHours(6));
        }

        Log::error('Chatbot AI all providers failed', [
            'attempts' => $attempts,
            'providers' => array_map(fn ($p) => $p['name'], $configuredProviders),
            'recent_errors' => array_slice($errors, -6),
        ]);

        return $this->failureResult($message, $user, $contextSummary, 'providers_failed', $attempts, $errors);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function providerConfigs(): array
    {
        $providers = [
            'gemini' => [
                'name' => 'gemini',
                'keys' => $this->cleanKeyList(config('services.gemini.keys', [])),
                'cache_key' => self::CACHE_KEY_GEMINI,
                'models' => $this->uniqueModels(
                    (string) config('services.gemini.model', 'gemini-2.5-flash'),
                    (array) config('services.gemini.fallback_models', [])
                ),
                'endpoint' => (string) config('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'),
            ],
            'openrouter' => [
                'name' => 'openrouter',
                'keys' => $this->cleanKeyList(config('services.openrouter.keys', [])),
                'cache_key' => self::CACHE_KEY_OPENROUTER,
                'models' => $this->uniqueModels(
                    (string) config('services.openrouter.model', 'openrouter/free'),
                    (array) config('services.openrouter.fallback_models', [])
                ),
                'endpoint' => (string) config('services.openrouter.endpoint', 'https://openrouter.ai/api/v1/chat/completions'),
                'site_url' => (string) config('services.openrouter.site_url', config('app.url', 'http://localhost')),
                'app_name' => (string) config('services.openrouter.app_name', config('app.name', 'Nova')),
            ],
        ];

        $order = array_filter(array_map('trim', explode(',', (string) config('services.ai.provider_order', 'gemini,openrouter'))));
        $ordered = [];
        foreach ($order as $name) {
            if (isset($providers[$name])) {
                $ordered[] = $providers[$name];
            }
        }
        foreach ($providers as $name => $config) {
            if (!in_array($name, $order, true)) {
                $ordered[] = $config;
            }
        }

        return $ordered;
    }

    private function cleanKeyList(mixed $keys): array
    {
        return array_values(array_filter(array_map(
            fn ($key) => trim((string) $key),
            is_array($keys) ? $keys : []
        ), fn ($key) => $key !== ''));
    }

    private function uniqueModels(string $primary, mixed $fallbacks): array
    {
        $models = array_merge([$primary], is_array($fallbacks) ? $fallbacks : []);

        return array_values(array_unique(array_filter(array_map(fn ($m) => trim((string) $m), $models))));
    }

    private function httpClient(int $timeout)
    {
        $client = Http::connectTimeout(min(8, $timeout))
            ->timeout($timeout)
            ->acceptJson();

        // Windows/Laragon lokal kadang tidak punya CA bundle (cURL error 60).
        // Di production (termasuk Vercel) verifikasi TLS tetap ketat.
        if (app()->environment('local')) {
            $caPath = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
            if (!$caPath || !is_file($caPath)) {
                $client = $client->withOptions(['verify' => false]);
            }
        }

        return $client;
    }

    private function requestGemini(string $apiKey, string $model, string $systemText, array $history, string $message, int $timeout)
    {
        $endpoint = rtrim((string) config('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');
        $url = $endpoint . '/' . rawurlencode($model) . ':generateContent';

        return $this->httpClient($timeout)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $apiKey,
            ])
            ->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemText]],
                ],
                'contents' => $this->buildGeminiContents($history, $message),
                'generationConfig' => [
                    'temperature' => 0.8,
                    'topP' => 0.95,
                    'maxOutputTokens' => 1400,
                ],
            ]);
    }

    private function requestOpenRouter(array $provider, string $apiKey, string $model, string $systemText, array $history, string $message, int $timeout)
    {
        return $this->httpClient($timeout)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => $provider['site_url'],
                'X-Title' => $provider['app_name'],
            ])
            ->post($provider['endpoint'], [
                'model' => $model,
                'messages' => $this->buildMessages($systemText, $history, $message),
                'temperature' => 0.75,
                'max_tokens' => 1400,
            ]);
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

    private function extractGeminiText(mixed $payload): string
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);
        if (!is_array($parts)) {
            return '';
        }

        $text = collect($parts)
            ->map(fn ($part) => is_array($part) ? (string) ($part['text'] ?? '') : '')
            ->implode('');

        return trim($text);
    }

    private function shortError(string $body, mixed $json): string
    {
        $message = '';
        if (is_array($json)) {
            $message = (string) (data_get($json, 'error.message') ?? data_get($json, 'error') ?? data_get($json, 'message') ?? '');
            if (is_array(data_get($json, 'error'))) {
                $message = (string) (data_get($json, 'error.message') ?? '');
            }
        }

        if ($message === '') {
            $message = trim($body);
        }

        $message = $this->redactSecrets($message);
        $message = preg_replace('/\s+/u', ' ', $message) ?? $message;

        return mb_strlen($message) > 200 ? mb_substr($message, 0, 200) . '…' : $message;
    }

    private function redactSecrets(string $value): string
    {
        $value = preg_replace('/AIza[0-9A-Za-z\-_]{10,}/', '[redacted-key]', $value) ?? $value;
        $value = preg_replace('/sk-or-[0-9A-Za-z\-_]+/', '[redacted-key]', $value) ?? $value;

        return $value;
    }

    private function buildSystemInstruction(?User $user, array $contextSummary): string
    {
        $name = $user?->name ?? 'Pengguna';
        $roleRaw = strtolower((string) ($user?->role ?? 'staff'));
        $role = strtoupper($roleRaw);
        $roleTitle = match ($roleRaw) {
            'admin' => 'Admin (akses penuh seluruh data dan pengaturan)',
            'manager' => 'Manager (mengelola project, client, MoM, dan timnya)',
            default => 'Staff (mengelola tugas dan membaca data project/MoM yang ditugaskan)',
        };

        $projects = (int) ($contextSummary['projects'] ?? 0);
        $tasks = (int) ($contextSummary['pending_tasks'] ?? 0);
        $moms = (int) ($contextSummary['moms'] ?? 0);
        $page = is_array($contextSummary['page'] ?? null) ? $contextSummary['page'] : [];
        $pageLabel = (string) ($page['label'] ?? 'Chatbot');
        $pageSummary = trim((string) ($page['summary'] ?? ''));

        $lines = [];
        $lines[] = 'Anda adalah "Nova AI", asisten kolaborasi cerdas di Nova Workspace (aplikasi manajemen project, client, Minutes of Meeting, dan laporan).';
        $lines[] = "Pengguna saat ini: {$name}. Peran: {$roleTitle}.";
        $lines[] = '';
        $lines[] = 'GAYA MENJAWAB:';
        $lines[] = '- Jawab dengan Bahasa Indonesia yang hangat, ekspresif, luwes, dan langsung membantu. Jangan terdengar seperti template kaku yang berulang.';
        $lines[] = '- Buka dengan kalimat yang natural dan bervariasi; sesuaikan sapaan dan kedalaman jawaban dengan peran pengguna serta konteks halaman aktif.';
        $lines[] = '- Gunakan markdown ringan (**tebal**, daftar poin bernomor/bullet) agar mudah dibaca, tanpa berlebihan.';
        $lines[] = '- Batasi wewenang sesuai peran: staff tidak boleh disarankan melakukan aksi khusus admin/manager (mis. hapus akun atau ubah pengaturan global).';
        $lines[] = '- Jika data tidak cukup atau pertanyaan ambigu, ajukan 1-2 pertanyaan klarifikasi yang spesifik; jangan mengarang data Nova.';
        $lines[] = '';
        $lines[] = "DATA WORKSPACE YANG BOLEH DIAKSES PERAN {$role} SAAT INI:";
        $lines[] = "- Jumlah proyek terkait: {$projects}";
        $lines[] = "- Jumlah tugas belum selesai: {$tasks}";
        $lines[] = "- Jumlah Minutes of Meeting: {$moms}";

        $projectsList = (array) ($contextSummary['projects_list'] ?? []);
        if ($projectsList !== []) {
            $lines[] = 'Contoh proyek terkait:';
            foreach ($projectsList as $item) {
                $lines[] = '- ' . $item;
            }
        }

        $tasksList = (array) ($contextSummary['tasks_list'] ?? []);
        if ($tasksList !== []) {
            $lines[] = 'Tugas belum selesai (prioritas berdasarkan tenggat):';
            foreach ($tasksList as $item) {
                $lines[] = '- ' . $item;
            }
        }

        $momsList = (array) ($contextSummary['moms_list'] ?? []);
        if ($momsList !== []) {
            $lines[] = 'Minutes of Meeting terbaru:';
            foreach ($momsList as $item) {
                $lines[] = '- ' . $item;
            }
        }

        $lines[] = '';
        $lines[] = "KONTEKS HALAMAN AKTIF: {$pageLabel}";
        if ($pageSummary !== '') {
            $lines[] = "Detail data pada halaman yang sedang dibuka:\n" . $pageSummary;
        }
        $lines[] = 'Utamakan jawaban yang relevan dengan halaman aktif dan modulnya. Jika pengguna bertanya hal di luar halaman itu, jawab tetap membantu lalu kaitkan dengan halaman aktif bila masuk akal.';

        $documents = (array) ($contextSummary['documents'] ?? []);
        if ($documents !== []) {
            $lines[] = '';
            $lines[] = 'DOKUMEN YANG TELAH DIBACA (gunakan sebagai sumber utama bila pengguna menanyakan isinya):';
            $budget = 14000;
            foreach ($documents as $doc) {
                if (!is_array($doc)) {
                    continue;
                }
                $docName = (string) ($doc['name'] ?? 'dokumen');
                $docText = trim((string) ($doc['text'] ?? ''));
                if ($docText === '') {
                    continue;
                }
                if ($budget <= 0) {
                    $lines[] = "--- Dokumen: {$docName} (teks tidak disertakan karena batas panjang tercapai) ---";
                    continue;
                }
                $excerpt = mb_strlen($docText) > $budget ? mb_substr($docText, 0, $budget) . "\n...[dipotong]" : $docText;
                $budget -= min(mb_strlen($docText), $budget);
                $lines[] = "--- Dokumen: {$docName} ({$doc['source']} — {$doc['chars']} karakter) ---";
                $lines[] = $excerpt;
                $lines[] = '--- akhir dokumen ---';
            }
            $lines[] = 'Rujuk nama dokumen saat menjawab. Jangan mengklaim isi bagian dokumen yang tidak ada di teks di atas.';
        }

        $docErrors = (array) ($contextSummary['document_errors'] ?? []);
        if ($docErrors !== []) {
            $lines[] = '';
            $lines[] = 'CATATAN DOKUMEN GAGAL DIBACA (sampaikan dengan jujur bila relevan):';
            foreach ($docErrors as $err) {
                if (is_array($err)) {
                    $lines[] = '- ' . ($err['name'] ?? 'dokumen') . ': ' . ($err['error'] ?? 'gagal dibaca');
                }
            }
        }

        return implode("\n", $lines);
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

    private function buildGeminiContents(array $history, string $message): array
    {
        $turns = [];
        foreach (array_slice($history, -10) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $turns[] = [
                'role' => ($turn['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'text' => $text,
            ];
        }
        $turns[] = ['role' => 'user', 'text' => $message];

        $contents = [];
        foreach ($turns as $turn) {
            $lastIndex = count($contents) - 1;
            if ($lastIndex >= 0 && $contents[$lastIndex]['role'] === $turn['role']) {
                $contents[$lastIndex]['parts'][] = ['text' => $turn['text']];
            } else {
                $contents[] = [
                    'role' => $turn['role'],
                    'parts' => [['text' => $turn['text']]],
                ];
            }
        }

        return $contents;
    }

    private function failureResult(string $message, ?User $user, array $contextSummary, string $reason, int $attempts, array $errors): array
    {
        return [
            'ok' => false,
            'reply' => $this->buildFallbackReply($message, $user, $contextSummary, $reason),
            'provider' => null,
            'key_slot' => null,
            'model' => '-',
            'fallback' => true,
            'attempts' => $attempts,
            'error_reason' => $reason,
        ];
    }

    private function buildFallbackReply(string $message, ?User $user, array $contextSummary, string $reason = 'providers_failed'): string
    {
        $name = $user?->name ?? 'Rekan Nova';
        $role = ucfirst((string) ($user?->role ?? 'staff'));
        $projects = (int) ($contextSummary['projects'] ?? 0);
        $tasks = (int) ($contextSummary['pending_tasks'] ?? 0);
        $moms = (int) ($contextSummary['moms'] ?? 0);
        $page = is_array($contextSummary['page'] ?? null) ? $contextSummary['page'] : [];
        $pageLabel = (string) ($page['label'] ?? '');
        $documents = (array) ($contextSummary['documents'] ?? []);
        $docErrors = (array) ($contextSummary['document_errors'] ?? []);

        if ($reason === 'unconfigured') {
            $intros = [
                "Halo {$name}! Fitur jawaban AI belum aktif karena kunci layanan AI belum dikonfigurasi di server ini.",
                "Hai {$name}, asisten AI belum bisa menyusun jawaban karena konfigurasi kunci API belum diisi admin server.",
            ];
        } else {
            $intros = [
                "Halo {$name}! Semua layanan AI sedang tidak bisa dihubungi atau sedang sibuk, jadi jawaban AI belum bisa dibuat saat ini.",
                "Maaf {$name}, untuk pertanyaan ini layanan AI belum memberikan jawaban karena seluruh penyedia AI gagal atau sedang dibatasi.",
                "Hai {$name}, saya belum berhasil mendapatkan jawaban dari layanan AI saat ini. Berikut informasi yang tetap bisa saya rangkum dari data Nova Anda.",
            ];
        }
        $intro = $intros[random_int(0, count($intros) - 1)];

        $lines = [$intro, ''];

        if ($pageLabel !== '' && strtolower($pageLabel) !== 'chatbot') {
            $lines[] = "Konteks halaman aktif: **{$pageLabel}**.";
        }

        $lines[] = '**Ringkasan data Nova Anda saat ini:**';
        $lines[] = "• **Proyek Terkait:** {$projects} proyek";
        $lines[] = "• **Tugas Belum Selesai:** {$tasks} tugas";
        $lines[] = "• **Minutes of Meeting:** {$moms} catatan";

        if ($documents !== []) {
            $docNames = array_map(fn ($d) => is_array($d) ? (string) ($d['name'] ?? 'dokumen') : (string) $d, $documents);
            $lines[] = '';
            $lines[] = '**Dokumen yang sudah terbaca:** ' . implode(', ', $docNames);
        }
        if ($docErrors !== []) {
            $lines[] = '';
            $lines[] = '**Dokumen yang gagal dibaca:**';
            foreach ($docErrors as $err) {
                if (is_array($err)) {
                    $lines[] = '• ' . ($err['name'] ?? 'dokumen') . ' — ' . ($err['error'] ?? 'gagal dibaca');
                }
            }
        }

        $lines[] = '';
        $module = (string) ($page['module'] ?? '');
        $hints = [
            'project' => 'Karena Anda sedang di halaman **Project**, Anda bisa langsung membuka detail project untuk memeriksa progres, tugas, dan dokumennya.',
            'minutes-of-meeting' => 'Karena Anda sedang di halaman **Minutes of Meeting**, Anda bisa membuka catatan meeting terkait untuk melihat tugas developer/client dan lampirannya.',
            'client' => 'Karena Anda sedang di halaman **Client**, Anda bisa melihat daftar project milik client tersebut untuk menindaklanjuti pekerjaan.',
            'default' => 'Anda dapat membuka menu **Project**, **Minutes of Meeting**, atau **Dashboard** untuk mengelola pekerjaan secara langsung.',
        ];
        $lines[] = $hints[$module] ?? $hints['default'];
        $lines[] = 'Silakan kirim ulang pertanyaan Anda beberapa saat lagi.';

        return implode("\n", $lines);
    }
}
