<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only access to the append-only activity log: filtering, listing, and
 * shaping records for both the web datatable and the JSON API.
 *
 * Every query goes through the model's ``visibleTo`` scope so a manager only
 * ever sees the activity of their own team and nobody can widen that scope
 * through query parameters.
 */
class ActivityLogService
{
    /** Relation used by both listings; keeps the payload small. */
    private const ACTOR_RELATION = 'user:id,name,role,photo,photo_pos_x,photo_pos_y,photo_zoom';

    /**
     * Base query for a listing: scoped to the viewer and filtered by the same
     * parameters the web datatable accepts (search, user_id, module, action,
     * date_range in WIB).
     */
    public function filteredQuery(User $viewer, array $filters = []): Builder
    {
        $query = ActivityLog::query()
            ->select('activity_logs.*')
            ->with(self::ACTOR_RELATION)
            ->visibleTo($viewer);

        $this->applySearch($query, trim((string) ($filters['search'] ?? '')));

        if (($filters['user_id'] ?? null) !== null && $filters['user_id'] !== '') {
            $query->where('activity_logs.user_id', (int) $filters['user_id']);
        }

        if (($filters['module'] ?? null) !== null && $filters['module'] !== '') {
            $this->applyModuleFilter($query, (string) $filters['module']);
        }

        if (($filters['action'] ?? null) !== null && $filters['action'] !== '') {
            $query->where('activity_logs.action', (string) $filters['action']);
        }

        $this->applyWibDateRangeFilter($query, $filters['date_range'] ?? null);

        return $query;
    }

    /**
     * Paginated list for the API, newest first by default.
     *
     * Supported filters: search, user_id, module, action, date_range,
     * sort_dir, per_page.
     */
    public function paginate(User $viewer, array $filters = []): LengthAwarePaginator
    {
        $query = $this->filteredQuery($viewer, $filters);

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy('activity_logs.created_at', $sortDir)->orderBy('activity_logs.id', $sortDir);

        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min(100, $perPage === 0 ? 15 : $perPage));

        $locale = $this->resolveActiveLocale($viewer);

        return $query->paginate($perPage)->through(
            fn (ActivityLog $log) => $this->formatListItem($log, $locale)
        );
    }

    /**
     * Load one record for the detail endpoint. Scope and policy are enforced by
     * the caller (ActivityLogPolicy::view), this only adds the actor relation.
     */
    public function find(int $id): ActivityLog
    {
        return ActivityLog::with(self::ACTOR_RELATION)->findOrFail($id);
    }

    /**
     * Normalized actor photo URL, identical to the web datatable/detail payload.
     */
    public function actorPhotoUrl(ActivityLog $log): string
    {
        return $log->user && $log->user->photo
            ? url('/user-photo/'.basename($log->user->photo))
            : asset('media/avatars/blank.png');
    }

    /**
     * Compact record shape for listings.
     *
     * @return array<string, mixed>
     */
    public function formatListItem(ActivityLog $log, ?string $locale = null): array
    {
        return [
            'id' => $log->id,
            'actor' => [
                'user_id' => $log->user_id,
                'name' => $log->actor_name,
                'role' => strtolower((string) ($log->actor_role ?: 'system')),
                'photo_url' => $this->actorPhotoUrl($log),
                'photo_style' => $log->user ? $log->user->photoStyle() : '',
            ],
            'action' => $log->action,
            'module' => $log->moduleKey(),
            'subject_type' => $log->subject_type ? class_basename($log->subject_type) : null,
            'subject_id' => $log->subject_id,
            'subject_label' => $log->subject_label,
            'project_id' => $log->project_id,
            'description' => $log->description,
            'ip' => $log->ip,
            'created_at' => $log->created_at,
            'created_at_iso' => $log->created_at ? $log->created_at->toIso8601String() : null,
            'created_at_wib' => $log->formattedWib($locale),
        ];
    }

    /**
     * Full record shape used by the detail view (web modal and API alike).
     *
     * @return array<string, mixed>
     */
    public function formatDetail(ActivityLog $log, ?string $locale = null): array
    {
        return [
            'id' => $log->id,
            'user_id' => $log->user_id,
            'actor_name' => $log->actor_name,
            'actor_role' => $log->actor_role,
            'actor_photo' => $this->actorPhotoUrl($log),
            'action' => $log->action,
            'module' => $log->moduleKey(),
            'subject_type' => $log->subject_type ? class_basename($log->subject_type) : null,
            'subject_id' => $log->subject_id,
            'subject_label' => $log->subject_label,
            'project_id' => $log->project_id,
            'description' => $log->description,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'ip' => $log->ip ?: '-',
            'user_agent' => $log->user_agent ?: '-',
            'device_summary' => $this->summarizeUserAgent($log->user_agent),
            'created_at_iso' => $log->created_at ? $log->created_at->toIso8601String() : null,
            'created_at_wib' => $log->formattedWib($locale),
        ];
    }

    /**
     * WIB formatting follows the user's language setting, defaulting to Indonesian.
     */
    public function resolveActiveLocale(?User $user): string
    {
        $lang = $user?->setting?->language ?: app()->getLocale();

        return in_array($lang, ['id', 'en', 'su'], true) ? $lang : 'id';
    }

    /**
     * Free-text search across the actor, action, subject, description, IP and
     * the JSON snapshots (cast to text, case-insensitively on PostgreSQL).
     */
    private function applySearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $isPgsql = $query->getConnection()->getDriverName() === 'pgsql';
        $like = $isPgsql ? 'ilike' : 'like';
        $pattern = "%{$search}%";

        $query->where(function (Builder $q) use ($pattern, $like, $isPgsql) {
            $q->where('activity_logs.actor_name', $like, $pattern)
                ->orWhere('activity_logs.actor_role', $like, $pattern)
                ->orWhere('activity_logs.action', $like, $pattern)
                ->orWhere('activity_logs.subject_label', $like, $pattern)
                ->orWhere('activity_logs.description', $like, $pattern)
                ->orWhere('activity_logs.ip', $like, $pattern);

            if ($isPgsql) {
                $q->orWhereRaw('activity_logs.old_values::text ILIKE ?', [$pattern])
                    ->orWhereRaw('activity_logs.new_values::text ILIKE ?', [$pattern]);
            } else {
                $q->orWhereRaw('CAST(activity_logs.old_values AS TEXT) LIKE ?', [$pattern])
                    ->orWhereRaw('CAST(activity_logs.new_values AS TEXT) LIKE ?', [$pattern]);
            }
        });
    }

    /**
     * Map a module key ("project", "mom", "auth", ...) onto its subject types.
     */
    private function applyModuleFilter(Builder $query, string $module): void
    {
        match ($module) {
            'project' => $query->where('activity_logs.subject_type', Project::class),
            'client' => $query->where('activity_logs.subject_type', Client::class),
            'mom' => $query->where('activity_logs.subject_type', MinutesOfMeeting::class),
            'task' => $query->where('activity_logs.subject_type', ProjectTask::class),
            'document' => $query->where('activity_logs.subject_type', ProjectDocument::class),
            'user' => $query->where('activity_logs.subject_type', User::class)->whereNotIn('activity_logs.action', ['login', 'logout']),
            'audio' => $query->where('activity_logs.subject_type', AudioTrack::class),
            'setting' => $query->whereIn('activity_logs.subject_type', [AppSetting::class, UserSetting::class]),
            'auth' => $query->whereIn('activity_logs.action', ['login', 'logout']),
            default => null,
        };
    }

    /**
     * Date-range filter ("YYYY-MM-DD" or "YYYY-MM-DD to YYYY-MM-DD") in WIB,
     * converted to the UTC instants the rows are stored in.
     */
    private function applyWibDateRangeFilter(Builder $query, ?string $dateRange): void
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

        $startUtc = Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->startOfDay()->utc();
        $endExclusiveUtc = Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->addDay()->startOfDay()->utc();

        $query->where('activity_logs.created_at', '>=', $startUtc)
            ->where('activity_logs.created_at', '<', $endExclusiveUtc);
    }

    /**
     * Readable "Browser · OS" summary of the stored user agent.
     */
    public function summarizeUserAgent(?string $userAgent): string
    {
        if (! $userAgent) {
            return '-';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'Chrome/') && ! str_contains($userAgent, 'Chromium') => 'Google Chrome',
            str_contains($userAgent, 'Firefox/') => 'Mozilla Firefox',
            str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/') => 'Safari',
            str_contains($userAgent, 'Symfony') || str_contains($userAgent, 'Guzzle') => 'HTTP Client',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} · {$os}";
    }
}
