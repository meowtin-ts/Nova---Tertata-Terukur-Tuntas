<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserSetting;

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
