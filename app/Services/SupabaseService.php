<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SupabaseService
{
    public function baseUrl(): string
    {
        return rtrim((string) config('supabase.url', ''), '/');
    }

    public function apiKey(): string
    {
        return (string) config('supabase.key', '');
    }

    public function isApiConfigured(): bool
    {
        return $this->baseUrl() !== '' && $this->apiKey() !== '';
    }

    /**
     * Check live PostgreSQL connection & basic table stats via PDO/Eloquent.
     */
    public function checkDatabaseConnection(): array
    {
        $startedAt = microtime(true);
        try {
            $driver = DB::connection()->getDriverName();
            $pdo = DB::connection()->getPdo();
            $versionRow = $this->databaseInfo($driver);
            $latencyMs = round((microtime(true) - $startedAt) * 1000, 1);

            return [
                'connected' => $pdo !== null,
                'driver' => DB::connection()->getDriverName(),
                'host' => config('database.connections.' . config('database.default') . '.host'),
                'port' => config('database.connections.' . config('database.default') . '.port'),
                'database' => $versionRow->database ?? config('database.connections.' . config('database.default') . '.database'),
                'username' => $versionRow->username ?? config('database.connections.' . config('database.default') . '.username'),
                'version' => $versionRow->version ?? null,
                'latency_ms' => $latencyMs,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'connected' => false,
                'driver' => config('database.default'),
                'host' => config('database.connections.' . config('database.default') . '.host'),
                'port' => config('database.connections.' . config('database.default') . '.port'),
                'database' => config('database.connections.' . config('database.default') . '.database'),
                'username' => config('database.connections.' . config('database.default') . '.username'),
                'version' => null,
                'latency_ms' => round((microtime(true) - $startedAt) * 1000, 1),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Read driver-specific server metadata so the status check also works on local SQLite/MySQL.
     */
    private function databaseInfo(string $driver): ?object
    {
        $sql = match ($driver) {
            'pgsql' => 'SELECT version() AS version, current_database() AS database, current_user AS username',
            'sqlite' => 'SELECT sqlite_version() AS version, NULL AS database, NULL AS username',
            'mysql', 'mariadb' => 'SELECT VERSION() AS version, DATABASE() AS database, CURRENT_USER() AS username',
            default => null,
        };

        if ($sql === null) {
            return null;
        }

        try {
            return DB::selectOne($sql);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Check Supabase REST (PostgREST) endpoint reachability using the publishable API key.
     */
    public function checkRestApi(): array
    {
        if (!$this->isApiConfigured()) {
            return [
                'configured' => false,
                'reachable' => false,
                'status' => null,
                'error' => 'SUPABASE_URL or SUPABASE_KEY is not configured.',
            ];
        }

        try {
            $response = $this->httpClient(6)
                ->get($this->baseUrl() . '/rest/v1/');

            return [
                'configured' => true,
                'reachable' => $response->successful() || $response->status() === 401 || $response->status() === 404,
                'status' => $response->status(),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'configured' => true,
                'reachable' => false,
                'status' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Query a Supabase PostgREST table using the publishable API key.
     */
    public function select(string $table, array $query = []): array
    {
        if (!$this->isApiConfigured()) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Supabase API is not configured.'];
        }

        try {
            $response = $this->httpClient(8)
                ->get($this->baseUrl() . '/rest/v1/' . ltrim($table, '/'), $query);

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'data' => $response->json() ?? [],
                'error' => $response->successful() ? null : $response->body(),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => $e->getMessage()];
        }
    }

    private function httpClient(int $timeout)
    {
        $client = Http::timeout($timeout)->withHeaders([
            'apikey' => $this->apiKey(),
            'Authorization' => 'Bearer ' . $this->apiKey(),
            'Accept' => 'application/json',
        ]);

        // On Windows local environments (e.g., Laragon) where php.ini lacks curl.cainfo,
        // avoid cURL error 60 while keeping strict TLS verification in non-local environments.
        if (app()->environment('local')) {
            $caPath = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
            if (!$caPath || !is_file($caPath)) {
                $client = $client->withOptions(['verify' => false]);
            }
        }

        return $client;
    }
}
