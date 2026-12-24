<?php

namespace App\Http\Controllers;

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
use App\Support\Csv;
use App\Support\Xlsx;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $user = Auth::user();

        $breadcrumb = [
            'main' => 'Activity Log',
            'sub' => 'Index',
        ];

        $usersQuery = User::query()->orderBy('name');
        if ($user->role === 'manager') {
            $usersQuery->where(function ($q) use ($user) {
                $q->where('id', $user->id)
                    ->orWhere('manager_id', $user->id);
            });
        }
        $users = $usersQuery->get(['id', 'name', 'role']);

        $modules = ['project', 'client', 'mom', 'task', 'document', 'user', 'setting', 'auth'];
        $actions = ActivityLog::ACTIONS;

        $activityFilters = $this->buildIndexFilters($request, $users, $modules, $actions);
        $searchValue = (string) $request->input('search', '');
        $sortDir = $this->resolveSortDir($request, 'sort', 'desc');

        $activityLogConfigJson = json_encode([
            'datatableUrl' => route('activity-logs.datatable'),
            'baseUrl' => url('activity-logs'),
            'defaultAvatarUrl' => asset('media/avatars/blank.png'),
        ]);

        return view('pages.activity-log.index', compact(
            'breadcrumb',
            'users',
            'modules',
            'actions',
            'activityFilters',
            'searchValue',
            'sortDir',
            'activityLogConfigJson'
        ));
    }

    public function datatable(Request $request)
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $user = Auth::user();
        $locale = $this->resolveActiveLocale($user);

        $query = ActivityLog::query()
            ->select('activity_logs.*')
            ->with('user:id,name,role,photo,photo_pos_x,photo_pos_y,photo_zoom')
            ->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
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

        if ($request->filled('user_id')) {
            $query->where('activity_logs.user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('module')) {
            $this->applyModuleFilter($query, (string) $request->input('module'));
        }

        if ($request->filled('action')) {
            $query->where('activity_logs.action', (string) $request->input('action'));
        }

        $this->applyWibDateRangeFilter($query, $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request, 'sort_dir', 'desc');
        if (empty($request->input('order'))) {
            $query->orderBy('activity_logs.created_at', $sortDir)
                ->orderBy('activity_logs.id', $sortDir);
        }

        return DataTables::of($query)
            ->addColumn('waktu', function (ActivityLog $row) use ($locale) {
                $iso = $row->created_at ? $row->created_at->toIso8601String() : '';
                $formatted = e($row->formattedWib($locale));

                return '<span class="nova-activity-time" data-iso="'.e($iso).'">'.$formatted.'</span>';
            })
            ->addColumn('pengguna', function (ActivityLog $row) {
                $actorPhoto = $row->user && $row->user->photo
                    ? url('/user-photo/'.basename($row->user->photo))
                    : asset('media/avatars/blank.png');
                $photoStyle = $row->user ? $row->user->photoStyle() : '';
                $role = strtolower((string) ($row->actor_role ?: 'system'));
                $roleClass = match ($role) {
                    'manager' => 'badge-light-info',
                    'staff' => 'badge-light-primary',
                    default => 'badge-light',
                };

                return '<div class="nova-activity-actor">'
                    .'<span class="nova-activity-actor__avatar-frame">'
                    .'<img src="'.e($actorPhoto).'" alt="'.e($row->actor_name).'" class="nova-activity-actor__avatar" style="'.e($photoStyle).'">'
                    .'</span>'
                    .'<div class="nova-activity-actor__meta">'
                    .'<span class="nova-activity-actor__name">'.e($row->actor_name).'</span>'
                    .'<span class="badge '.$roleClass.' text-capitalize nova-activity-actor__role">'.e($role).'</span>'
                    .'</div>'
                    .'</div>';
            })
            ->addColumn('aksi', function (ActivityLog $row) {
                $badgeClass = $this->actionBadgeClass($row->action);
                $i18nKey = 'activity_log.action_'.$row->action;
                $label = $this->actionFallbackLabel($row->action);

                return '<span class="badge '.$badgeClass.'" data-i18n="'.e($i18nKey).'">'.e($label).'</span>';
            })
            ->addColumn('objek', function (ActivityLog $row) {
                $module = $row->moduleKey();
                $moduleI18n = 'activity_log.module_'.$module;
                $subjectLabel = $row->subject_label ? e($row->subject_label) : '-';

                return '<div class="nova-activity-subject">'
                    .'<span class="badge badge-light nova-activity-subject__module" data-i18n="'.e($moduleI18n).'">'.e(ucfirst($module)).'</span>'
                    .'<span class="nova-activity-subject__label">'.$subjectLabel.'</span>'
                    .'</div>';
            })
            ->addColumn('keterangan', function (ActivityLog $row) {
                $desc = $row->description ?: '-';

                return '<span class="nova-activity-desc">'.e(Str::limit($desc, 110)).'</span>';
            })
            ->addColumn('action', function (ActivityLog $row) {
                return $this->renderActionButtons([
                    [
                        'type' => 'view',
                        'class' => 'btn-show-activity-log',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ]);
            })
            ->rawColumns(['waktu', 'pengguna', 'aksi', 'objek', 'keterangan', 'action'])
            ->make(true);
    }

    /**
     * Export the activity log (with active filters) as CSV.
     */
    public function export(Request $request)
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $user = Auth::user();
        $query = ActivityLog::query()
            ->with('user:id,name')
            ->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $isPgsql = $query->getConnection()->getDriverName() === 'pgsql';
            $like = $isPgsql ? 'ilike' : 'like';
            $pattern = "%{$search}%";

            $query->where(function (Builder $q) use ($pattern, $like) {
                $q->where('activity_logs.actor_name', $like, $pattern)
                    ->orWhere('activity_logs.actor_role', $like, $pattern)
                    ->orWhere('activity_logs.action', $like, $pattern)
                    ->orWhere('activity_logs.subject_label', $like, $pattern)
                    ->orWhere('activity_logs.description', $like, $pattern)
                    ->orWhere('activity_logs.ip', $like, $pattern);
            });
        }

        if ($request->filled('user_id')) {
            $query->where('activity_logs.user_id', (int) $request->input('user_id'));
        }
        if ($request->filled('module')) {
            $this->applyModuleFilter($query, (string) $request->input('module'));
        }
        if ($request->filled('action')) {
            $query->where('activity_logs.action', (string) $request->input('action'));
        }
        $this->applyWibDateRangeFilter($query, $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request, 'sort_dir', 'desc');
        $query->orderBy('activity_logs.created_at', $sortDir)->orderBy('activity_logs.id', $sortDir);

        $headers = ['No', 'Waktu (WIB)', 'Pengguna', 'Role', 'Aksi', 'Modul', 'Objek', 'Keterangan', 'IP'];
        $rows = [];
        if (! $request->boolean('template')) {
            $index = 0;
            foreach ($query->cursor() as $log) {
                $rows[] = [
                    ++$index,
                    $log->formattedWib('id'),
                    $log->actor_name,
                    $log->actor_role ?: 'system',
                    $log->action,
                    $log->moduleKey(),
                    $log->subject_label ?: '-',
                    $log->description ?: '-',
                    $log->ip ?: '-',
                ];
            }
        }

        if ($request->boolean('template')) {
            return Csv::download('template-activity-log.csv', $headers, $rows);
        }
        if ($request->input('format') === 'csv') {
            return Csv::download('activity-log-' . now()->format('Ymd-His') . '.csv', $headers, $rows);
        }

        return Xlsx::download('activity-log-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    public function show($id)
    {
        $log = ActivityLog::with('user:id,name,role,photo,photo_pos_x,photo_pos_y,photo_zoom')->findOrFail($id);
        Gate::authorize('view', $log);

        $locale = $this->resolveActiveLocale(Auth::user());
        $actorPhoto = $log->user && $log->user->photo
            ? url('/user-photo/'.basename($log->user->photo))
            : asset('media/avatars/blank.png');

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $log->id,
                'user_id' => $log->user_id,
                'actor_name' => $log->actor_name,
                'actor_role' => $log->actor_role,
                'actor_photo' => $actorPhoto,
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
            ],
        ]);
    }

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

    private function resolveActiveLocale(?User $user): string
    {
        $lang = $user?->setting?->language ?: app()->getLocale();

        return in_array($lang, ['id', 'en', 'su'], true) ? $lang : 'id';
    }

    private function actionBadgeClass(string $action): string
    {
        return match ($action) {
            'create', 'upload', 'login' => 'badge-light-success',
            'update', 'replace_file', 'setting_change' => 'badge-light-info',
            'delete', 'delete_file' => 'badge-light-danger',
            'logout' => 'badge-light-warning',
            default => 'badge-light',
        };
    }

    private function actionFallbackLabel(string $action): string
    {
        return match ($action) {
            'create' => 'Buat',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'upload' => 'Unggah File',
            'replace_file' => 'Ganti File',
            'delete_file' => 'Hapus File',
            'login' => 'Login',
            'logout' => 'Logout',
            'setting_change' => 'Ubah Pengaturan',
            default => ucfirst($action),
        };
    }

    private function summarizeUserAgent(?string $userAgent): string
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

    private function buildIndexFilters(Request $request, $users, array $modules, array $actions): array
    {
        $userOptions = $users->map(fn ($u) => [
            'value' => (string) $u->id,
            'label' => $u->name.' ('.ucfirst((string) $u->role).')',
        ])->values()->all();

        $moduleOptions = collect($modules)->map(fn ($mod) => [
            'value' => $mod,
            'label' => ucfirst($mod),
            'i18n' => 'activity_log.module_'.$mod,
        ])->values()->all();

        $actionOptions = collect($actions)->map(fn ($act) => [
            'value' => $act,
            'label' => $this->actionFallbackLabel($act),
            'i18n' => 'activity_log.action_'.$act,
        ])->values()->all();

        return [
            [
                'type' => 'select',
                'id' => 'filterActivityUser',
                'name' => 'user_id',
                'placeholder' => 'Semua Pengguna',
                'placeholderI18n' => 'activity_log.all_users',
                'searchPlaceholder' => 'Cari pengguna...',
                'searchPlaceholderI18n' => 'activity_log.search_user',
                'value' => $request->input('user_id', ''),
                'options' => $userOptions,
            ],
            [
                'type' => 'select',
                'id' => 'filterActivityModule',
                'name' => 'module',
                'placeholder' => 'Semua Modul',
                'placeholderI18n' => 'activity_log.all_modules',
                'searchPlaceholder' => 'Cari modul...',
                'searchPlaceholderI18n' => 'activity_log.search_module',
                'value' => $request->input('module', ''),
                'options' => $moduleOptions,
            ],
            [
                'type' => 'select',
                'id' => 'filterActivityAction',
                'name' => 'action',
                'placeholder' => 'Semua Aksi',
                'placeholderI18n' => 'activity_log.all_actions',
                'searchPlaceholder' => 'Cari aksi...',
                'searchPlaceholderI18n' => 'activity_log.search_action',
                'value' => $request->input('action', ''),
                'options' => $actionOptions,
            ],
            [
                'type' => 'date-range',
                'id' => 'filterActivityDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal (WIB)...',
                'placeholderI18n' => 'activity_log.date_range_wib',
                'value' => $request->input('date_range', ''),
            ],
        ];
    }
}
