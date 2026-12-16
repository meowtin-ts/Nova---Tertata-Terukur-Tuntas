<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\StoreAppSettingRequest;
use App\Http\Requests\Settings\UpdateAppSettingRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Models\AppSetting;
use App\Models\UserSetting;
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

    public function preferences()
    {
        $setting = UserSetting::firstOrCreate(
            ['user_id' => Auth::id()],
            UserSetting::defaults()
        );

        return response()->json([
            'status' => true,
            'data' => $setting,
        ]);
    }

    public function updatePreferences(UpdatePreferencesRequest $request)
    {
        $setting = UserSetting::firstOrCreate(
            ['user_id' => Auth::id()],
            UserSetting::defaults()
        );

        $setting->update($request->validated());

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Preferensi pengaturan berhasil disimpan.',
                'data' => $setting->fresh(),
            ]);
        }

        return back()->with('success', 'Preferensi pengaturan berhasil disimpan.');
    }

    public function resetPreferences(Request $request)
    {
        $userId = Auth::id();
        UserSetting::where('user_id', $userId)->delete();
        $setting = UserSetting::create(array_merge(['user_id' => $userId], UserSetting::defaults()));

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

        $query = AppSetting::with('updater');

        $search = $this->resolveSearchQuery($request);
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

        if ($request->filled('setting_group')) {
            $query->where('setting_group', $request->input('setting_group'));
        }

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

    public function storeAppSetting(StoreAppSettingRequest $request)
    {
        $validated = $request->validated();

        $setting = AppSetting::create([
            'setting_key' => $validated['setting_key'],
            'setting_label' => $validated['setting_label'],
            'setting_value' => $validated['setting_value'] ?? '',
            'setting_group' => $validated['setting_group'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil ditambahkan.',
            'data' => $setting,
        ]);
    }

    public function showAppSetting($id)
    {
        $setting = AppSetting::with('updater')->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $setting,
        ]);
    }

    public function updateAppSetting(UpdateAppSettingRequest $request, $id)
    {
        $setting = AppSetting::findOrFail($id);
        $validated = $request->validated();

        $setting->update([
            'setting_label' => $validated['setting_label'],
            'setting_value' => $validated['setting_value'] ?? '',
            'setting_group' => $validated['setting_group'],
            'description' => $validated['description'] ?? null,
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil diperbarui.',
            'data' => $setting->fresh(),
        ]);
    }

    public function destroyAppSetting($id)
    {
        $setting = AppSetting::findOrFail($id);

        if ($setting->is_system) {
            return response()->json([
                'status' => false,
                'message' => 'Pengaturan sistem inti tidak dapat dihapus.',
            ], 422);
        }

        $setting->delete();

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
