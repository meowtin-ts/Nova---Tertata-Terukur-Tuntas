<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Handles user preference defaults, app settings seeding, and settings page data.
 */
class SettingService
{
    public function buildSettingsPageData(User $user, SupabaseService $supabase): array
    {
        $userSetting = UserSetting::firstOrCreate(
            ['user_id' => $user->id],
            UserSetting::defaults()
        );

        $this->ensureDefaultAppSettings($user->id);

        $dbStatus = $supabase->checkDatabaseConnection();
        $restStatus = [
            'configured' => $supabase->isApiConfigured(),
            'url' => $supabase->baseUrl(),
        ];

        $tracks = $user->audioTracks()->orderBy('sort_order')->get();

        return [
            'breadcrumb' => ['main' => 'Pengaturan', 'sub' => 'Index'],
            'user' => $user,
            'userSetting' => $userSetting,
            'dbStatus' => $dbStatus,
            'restStatus' => $restStatus,
            'tracks' => $tracks,
            'settingsInitData' => [
                'preferencesUrl' => route('settings.preferences.update'),
                'resetUrl' => route('settings.preferences.reset'),
                'supabaseStatusUrl' => route('settings.supabase.status'),
                'datatableUrl' => route('settings.datatable'),
                'appStoreUrl' => route('settings.app.store'),
                'appBaseUrl' => url('/settings/app'),
                'csrf' => csrf_token(),
                'canManageAppSettings' => in_array($user->role, ['admin', 'manager'], true),
            ],
        ];
    }

    public function getPreferences(User $user): UserSetting
    {
        return UserSetting::firstOrCreate(
            ['user_id' => $user->id],
            UserSetting::defaults()
        );
    }

    public function updatePreferences(User $user, array $validated): UserSetting
    {
        $setting = $this->getPreferences($user);
        $setting->update($validated);

        return $setting->fresh();
    }

    public function resetPreferences(User $user): UserSetting
    {
        UserSetting::where('user_id', $user->id)->delete();

        return UserSetting::create(array_merge(['user_id' => $user->id], UserSetting::defaults()));
    }

    /**
     * Query pengaturan aplikasi dengan filter yang sama untuk web datatable dan API.
     */
    public function appSettingsQuery(array $filters = []): Builder
    {
        $query = AppSetting::with('updater');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('setting_key', $like, "%{$search}%")
                    ->orWhere('setting_label', $like, "%{$search}%")
                    ->orWhere('setting_value', $like, "%{$search}%")
                    ->orWhere('setting_group', $like, "%{$search}%")
                    ->orWhere('description', $like, "%{$search}%");
            });
        }

        if (! empty($filters['setting_group'])) {
            $query->where('setting_group', $filters['setting_group']);
        }

        return $query;
    }

    public function paginateAppSettings(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min(100, $perPage));
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        return $this->appSettingsQuery($filters)
            ->orderBy('setting_group', 'asc')
            ->orderBy('id', $sortDir)
            ->paginate($perPage);
    }

    public function findAppSetting(int $id): AppSetting
    {
        return AppSetting::with('updater')->findOrFail($id);
    }

    public function createAppSetting(array $validated, ?int $actorId): AppSetting
    {
        return AppSetting::create([
            'setting_key' => $validated['setting_key'],
            'setting_label' => $validated['setting_label'],
            'setting_value' => $validated['setting_value'] ?? '',
            'setting_group' => $validated['setting_group'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'updated_by' => $actorId,
        ]);
    }

    public function updateAppSetting(AppSetting $setting, array $validated, ?int $actorId): AppSetting
    {
        $setting->update([
            'setting_label' => $validated['setting_label'],
            'setting_value' => $validated['setting_value'] ?? '',
            'setting_group' => $validated['setting_group'],
            'description' => $validated['description'] ?? null,
            'updated_by' => $actorId,
        ]);

        return $setting->fresh();
    }

    public function deleteAppSetting(AppSetting $setting): bool
    {
        if ($setting->is_system) {
            return false;
        }

        $setting->delete();

        return true;
    }

    private function likeOperator(): string
    {
        try {
            return DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        } catch (\Throwable $e) {
            return 'like';
        }
    }

    public function ensureDefaultAppSettings(?int $userId): void
    {
        if (AppSetting::count() > 0) {
            return;
        }

        $defaults = [
            [
                'setting_key' => 'workspace_name',
                'setting_label' => 'Nama Workspace',
                'setting_value' => 'Nova Workspace',
                'setting_group' => 'general',
                'description' => 'Nama resmi workspace yang tampil pada laporan dan header aplikasi.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'project_code_prefix',
                'setting_label' => 'Prefix Kode Project',
                'setting_value' => 'PRJ',
                'setting_group' => 'project',
                'description' => 'Awalan kode otomatis saat membuat project baru.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'client_code_prefix',
                'setting_label' => 'Prefix Kode Client',
                'setting_value' => 'CL',
                'setting_group' => 'project',
                'description' => 'Awalan kode otomatis saat membuat client baru.',
                'is_system' => true,
            ],
            [
                'setting_key' => 'default_meeting_location',
                'setting_label' => 'Lokasi Meeting Default',
                'setting_value' => 'Online / Ruang Rapat Utama',
                'setting_group' => 'general',
                'description' => 'Saran lokasi awal saat membuat Minutes of Meeting baru.',
                'is_system' => false,
            ],
            [
                'setting_key' => 'supabase_pooler_mode',
                'setting_label' => 'Mode Pooler Supabase',
                'setting_value' => 'Session Pooler (Port 5432)',
                'setting_group' => 'supabase',
                'description' => 'Konfigurasi pooler PostgreSQL aktif pada server Supabase.',
                'is_system' => true,
            ],
        ];

        AppSetting::withoutEvents(function () use ($defaults, $userId) {
            foreach ($defaults as $item) {
                AppSetting::firstOrCreate(
                    ['setting_key' => $item['setting_key']],
                    array_merge($item, ['updated_by' => $userId])
                );
            }
        });
    }
}
