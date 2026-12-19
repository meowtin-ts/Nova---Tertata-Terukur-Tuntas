<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\StoreAppSettingRequest;
use App\Http\Requests\Settings\UpdateAppSettingRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Models\AppSetting;
use App\Services\SettingService;
use App\Services\SupabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class SettingController extends Controller
{
    public function index(SupabaseService $supabase, SettingService $settingService)
    {
        $data = $settingService->buildSettingsPageData(Auth::user(), $supabase);
        $data['settingFilters'] = [
            [
                'type' => 'select',
                'id' => 'filterSettingGroup',
                'name' => 'setting_group',
                'placeholder' => 'Semua Grup',
                'placeholderI18n' => 'settings.all_groups',
                'searchPlaceholder' => 'Cari grup...',
                'value' => '',
                'options' => [
                    ['value' => 'general', 'label' => 'General'],
                    ['value' => 'project', 'label' => 'Project'],
                    ['value' => 'notification', 'label' => 'Notification'],
                    ['value' => 'supabase', 'label' => 'Supabase'],
                ],
            ],
        ];

        $data['settingsConfigJson'] = json_encode([
            'preferencesUpdateUrl' => route('settings.preferences.update'),
            'preferencesResetUrl' => route('settings.preferences.reset'),
            'supabaseStatusUrl' => route('settings.supabase.status'),
            'datatableUrl' => route('settings.datatable'),
            'appSettingsBaseUrl' => url('settings/app'),
        ]);

        return view('pages.settings.index', $data);
    }

    public function preferences(SettingService $settingService)
    {
        $setting = $settingService->getPreferences(Auth::user());

        return response()->json([
            'status' => true,
            'data' => $setting,
        ]);
    }

    public function updatePreferences(UpdatePreferencesRequest $request, SettingService $settingService)
    {
        $setting = $settingService->updatePreferences(Auth::user(), $request->validated());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Preferensi pengaturan berhasil disimpan.',
                'data' => $setting,
            ]);
        }

        return back()->with('success', 'Preferensi pengaturan berhasil disimpan.');
    }

    public function resetPreferences(Request $request, SettingService $settingService)
    {
        $setting = $settingService->resetPreferences(Auth::user());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Preferensi dikembalikan ke default.',
                'data' => $setting,
            ]);
        }

        return back()->with('success', 'Preferensi dikembalikan ke default.');
    }

    public function datatable(Request $request, SettingService $settingService)
    {
        $settingService->ensureDefaultAppSettings(Auth::id());

        $query = $settingService->appSettingsQuery([
            'search' => $this->resolveSearchQuery($request),
            'setting_group' => $request->input('setting_group'),
        ]);

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('setting_group', 'asc')->orderBy('id', $sortDir);
        }

        $user = Auth::user();
        $canManage = $user && in_array($user->role, ['admin', 'manager'], true);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('setting_group', function ($row) {
                $colors = [
                    'general' => 'badge-light-primary',
                    'project' => 'badge-light-info',
                    'notification' => 'badge-light-success',
                    'supabase' => 'badge-light-dark',
                ];
                $cls = $colors[$row->setting_group] ?? 'badge-light';

                return '<span class="badge ' . $cls . ' text-capitalize">' . e($row->setting_group) . '</span>';
            })
            ->addColumn('updated_by_name', fn ($row) => $row->updater->name ?? 'System')
            ->addColumn('action', function ($row) use ($canManage) {
                $buttons = [
                    [
                        'type' => 'view',
                        'class' => 'btn-show-setting',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ];

                if ($canManage) {
                    $buttons[] = [
                        'type' => 'edit',
                        'class' => 'btn-edit-setting',
                        'id' => $row->id,
                        'title' => 'Edit',
                        'i18n' => 'common.edit',
                    ];

                    if (!$row->is_system) {
                        $buttons[] = [
                            'type' => 'delete',
                            'class' => 'btn-delete-setting',
                            'id' => $row->id,
                            'title' => 'Hapus',
                            'i18n' => 'common.delete',
                        ];
                    }
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['setting_group', 'action'])
            ->make(true);
    }

    public function storeAppSetting(StoreAppSettingRequest $request, SettingService $settingService)
    {
        $setting = $settingService->createAppSetting($request->validated(), Auth::id());

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil ditambahkan.',
            'data' => $setting,
        ]);
    }

    public function showAppSetting($id, SettingService $settingService)
    {
        $setting = $settingService->findAppSetting((int) $id);

        return response()->json([
            'status' => true,
            'data' => $setting,
        ]);
    }

    public function updateAppSetting(UpdateAppSettingRequest $request, $id, SettingService $settingService)
    {
        $setting = AppSetting::findOrFail($id);
        $setting = $settingService->updateAppSetting($setting, $request->validated(), Auth::id());

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil diperbarui.',
            'data' => $setting,
        ]);
    }

    public function destroyAppSetting($id, SettingService $settingService)
    {
        $setting = AppSetting::findOrFail($id);

        if (! $settingService->deleteAppSetting($setting)) {
            return response()->json([
                'status' => false,
                'message' => 'Pengaturan sistem inti tidak dapat dihapus.',
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil dihapus.',
        ]);
    }

    public function testSupabaseConnection(SupabaseService $supabase)
    {
        return response()->json([
            'status' => true,
            'database' => $supabase->checkDatabaseConnection(),
            'rest_api' => $supabase->checkRestApi(),
        ]);
    }
}
