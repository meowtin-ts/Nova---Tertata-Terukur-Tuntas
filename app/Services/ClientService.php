<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles Client listing, code generation, persistence, and deletion rules.
 */
class ClientService
{
    /**
     * Build the filtered query shared by the web datatable and the API listing.
     *
     * Supported filters: search, client_type, status, date_range.
     */
    public function filteredQuery(array $filters = []): Builder
    {
        $query = Client::query();

        $search = trim((string) ($filters['search'] ?? ''));
        $query->search($search, $this->likeOperator());

        if (($filters['client_type'] ?? null) !== null && $filters['client_type'] !== '') {
            $query->where('client_type', $filters['client_type']);
        }

        if (($filters['status'] ?? null) !== null && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $this->applyDateRangeFilter($query, 'created_at', $filters['date_range'] ?? null);

        return $query;
    }

    /**
     * Paginate clients for API listing.
     *
     * Additional filters: sort_by, sort_dir, per_page.
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = $this->filteredQuery($filters)->withCount('projects');

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortBy = (string) ($filters['sort_by'] ?? 'created_at');
        if (! in_array($sortBy, ['client_code', 'client_name', 'client_type', 'status', 'created_at', 'id'], true)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir);

        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min(100, $perPage === 0 ? 15 : $perPage));

        return $query->paginate($perPage);
    }

    /**
     * Load a client with its projects (latest first) for the detail endpoint.
     */
    public function findWithProjects(int $id): Client
    {
        return Client::with([
            'projects' => fn ($q) => $q
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->select(['id', 'client_id', 'project_code', 'project_name', 'status', 'phase', 'progress', 'start_date', 'end_date']),
        ])->findOrFail($id);
    }

    public function createClient(array $data): Client
    {
        return Client::create([
            'client_code' => $this->resolveClientCode($data['client_code'] ?? null),
            'client_name' => $data['client_name'],
            'client_type' => $data['client_type'] ?? null,
            'pic_name' => $data['pic_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function updateClient(Client $client, array $data): Client
    {
        $client->update([
            'client_name' => $data['client_name'],
            'client_type' => $data['client_type'] ?? null,
            'pic_name' => $data['pic_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? $client->status,
        ]);

        return $client->fresh();
    }

    /**
     * Delete a client, refusing when it still has (non-trashed) projects.
     *
     * Soft-deleted projects are force-deleted first because the FK cascade still
     * enforces on soft-deleted rows.
     *
     * @throws ValidationException
     */
    public function deleteClient(Client $client): void
    {
        if ($client->hasActiveProjects()) {
            throw ValidationException::withMessages([
                'client' => 'Client masih memiliki proyek aktif. Silakan hapus semua proyek terlebih dahulu.',
            ]);
        }

        $client->forceDeleteTrashedProjects();
        $client->delete();
    }

    /**
     * Use the supplied code, otherwise generate the next "CL-000" sequence number.
     */
    public function resolveClientCode(?string $clientCode): string
    {
        if (! empty($clientCode)) {
            return $clientCode;
        }

        $lastClient = Client::orderBy('id', 'desc')->first();
        $lastNumber = $lastClient && preg_match('/(\d+)$/', (string) $lastClient->client_code, $m)
            ? (int) $m[1]
            : 0;

        return 'CL-'.str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve case-insensitive LIKE operator ("ilike" on PostgreSQL, "like" otherwise).
     */
    private function likeOperator(): string
    {
        try {
            return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        } catch (\Throwable $e) {
            return 'like';
        }
    }

    /**
     * Apply a single date or date-range ("YYYY-MM-DD to YYYY-MM-DD") filter.
     */
    private function applyDateRangeFilter($query, string $column, ?string $dateRange): void
    {
        $raw = trim((string) $dateRange);
        if ($raw === '') {
            return;
        }

        $parts = preg_split('/\s+to\s+/i', $raw);
        $start = trim($parts[0] ?? '');
        $end = trim($parts[1] ?? $start);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return;
        }

        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        $query->whereDate($column, '>=', $start)->whereDate($column, '<=', $end);
    }
}
