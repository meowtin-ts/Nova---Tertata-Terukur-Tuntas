<?php

namespace App\Services;

use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Handles User Management listing, creation, updates, and safe cascading deletion.
 */
class UserManagementService
{
    /**
     * Paginate users for API listing with the same filters as the web datatable.
     *
     * Supported filters: search, role (incl. "manager_staff"), date_range,
     * sort_by, sort_dir, per_page.
     */
    public function paginateUsers(array $filters = []): LengthAwarePaginator
    {
        $query = User::query()->with('manager:id,name,email,role');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('email', $like, "%{$search}%")
                    ->orWhere('pic_user', $like, "%{$search}%")
                    ->orWhere('role', $like, "%{$search}%");
            });
        }

        $role = $filters['role'] ?? null;
        if ($role !== null && $role !== '') {
            if ($role === 'manager_staff') {
                $query->whereIn('role', ['manager', 'staff']);
            } else {
                $query->where('role', $role);
            }
        }

        $category = $filters['category'] ?? null;
        if ($category !== null && $category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        $this->applyDateRangeFilter($query, 'created_at', $filters['date_range'] ?? null);

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortBy = (string) ($filters['sort_by'] ?? 'created_at');
        if (! in_array($sortBy, ['name', 'email', 'role', 'pic_user', 'created_at', 'id'], true)) {
            $sortBy = 'created_at';
        }

        $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir);

        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min(100, $perPage === 0 ? 15 : $perPage));

        return $query->paginate($perPage);
    }

    /**
     * Load a user with manager, assigned tasks, and created projects for detail.
     */
    public function findWithRelations(int $id): User
    {
        return User::with(['manager', 'assignedTasks.project', 'createdProjects'])->findOrFail($id);
    }

    /**
     * Resolve case-insensitive LIKE operator (PostgreSQL uses "ilike").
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

    public function createUser(array $validated, ?UploadedFile $photo): array
    {
        if ($photo) {
            $filename = time().'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $photo->getClientOriginalName());
            if (! MediaStorage::storeUploaded($photo, 'users', $filename)) {
                return [
                    'ok' => false,
                    'error' => MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi user tidak disimpan'),
                ];
            }
            $validated['photo'] = $filename;
        }

        $validated['manager_id'] = $validated['role'] === 'staff' ? ($validated['manager_id'] ?? null) : null;
        $validated['category'] = $validated['role'] === 'staff' ? ($validated['category'] ?? null) : null;
        $validated['password'] = Hash::make($validated['password']);
        $validated['pic_user'] = $validated['pic_user'] ?? strtoupper(substr(preg_replace('/\s+/', '', $validated['name']), 0, 6));

        return [
            'ok' => true,
            'user' => User::create($validated),
        ];
    }

    public function updateUser(User $target, array $validated, ?UploadedFile $photo): array
    {
        if ($photo) {
            $stored = MediaStorage::storeUploaded($photo, 'users');
            if (! $stored) {
                return [
                    'ok' => false,
                    'error' => MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi perubahan tidak disimpan'),
                ];
            }
            $validated['photo'] = basename($stored);
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($validated['role'] !== 'staff') {
            $validated['manager_id'] = null;
            $validated['category'] = null;
        } else {
            $validated['category'] = $validated['category'] ?? null;
        }

        $roleChanged = ($validated['role'] ?? $target->role) !== $target->role;

        $target->update($validated);

        if ($roleChanged) {
            // A role change resets access to the defaults of the new role.
            app(PermissionService::class)->resetForRole($target, (string) $validated['role']);
        }

        return [
            'ok' => true,
            'user' => $target->fresh(),
        ];
    }

    public function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user) {
            $userId = $user->id;

            $nullableRefs = [
                ['users', 'manager_id'],
                ['minutes_of_meetings', 'created_by'],
                ['projects', 'created_by'],
                ['projects', 'updated_by'],
                ['project_tasks', 'updated_by'],
                ['project_tasks', 'user_id'],
                ['tickets', 'assigned_to'],
                ['mom_leaves', 'reviewed_by'],
                ['notifications', 'actor_id'],
                ['audio_tracks', 'uploaded_by'],
                ['app_settings', 'updated_by'],
            ];

            foreach ($nullableRefs as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->update([$column => null]);
                }
            }

            $ownedRows = [
                ['notifications', 'user_id'],
                ['user_settings', 'user_id'],
                ['chatbot_messages', 'user_id'],
                ['chatbot_conversations', 'user_id'],
                ['tickets', 'created_by'],
                ['mom_leaves', 'user_id'],
                ['project_members', 'user_id'],
                ['sessions', 'user_id'],
            ];

            foreach ($ownedRows as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->delete();
                }
            }

            $user->delete();
        });
    }
}
