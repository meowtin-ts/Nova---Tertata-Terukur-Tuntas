<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\UserSetting;
use App\Services\SupabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class SettingController extends Controller
{
    public function index(SupabaseService $supabase)
    {
        $breadcrumb = [
            'main' => 'Pengaturan',
            'sub'  => 'Index',
        ];

        $user = Auth::user();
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

        // Get audio tracks for the current user
        $tracks = $user->audioTracks()->orderBy('sort_order')->get();

        return view('pages.settings.index', compact(
            'breadcrumb',
            'user',
            'userSetting',
            'dbStatus',
            'restStatus',
            'tracks'
        ));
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

    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'theme' => ['sometimes', Rule::in(['light', 'dark'])],
            'language' => ['sometimes', Rule::in(['id', 'ja'])],
            'notifications_enabled' => ['sometimes', 'boolean'],
            'email_notifications' => ['sometimes', 'boolean'],
            'music_enabled' => ['sometimes', 'boolean'],
            'music_volume' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'date_format' => ['sometimes', 'string', 'max:32'],
            'items_per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50, 100])],
        ]);

        $setting = UserSetting::firstOrCreate(
            ['user_id' => Auth::id()],
            UserSetting::defaults()
        );

        $setting->update($validated);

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

    public function datatable(Request $request)
    {
        $this->ensureDefaultAppSettings(Auth::id());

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

    public function storeAppSetting(Request $request)
    {
        $validated = $request->validate([
            'setting_key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_\.\-]+$/', 'unique:app_settings,setting_key'],
            'setting_label' => ['required', 'string', 'max:255'],
            'setting_value' => ['nullable', 'string', 'max:2000'],
            'setting_group' => ['required', Rule::in(['general', 'project', 'notification', 'supabase'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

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

    public function updateAppSetting(Request $request, $id)
    {
        $setting = AppSetting::findOrFail($id);

        $validated = $request->validate([
            'setting_label' => ['required', 'string', 'max:255'],
            'setting_value' => ['nullable', 'string', 'max:2000'],
            'setting_group' => ['required', Rule::in(['general', 'project', 'notification', 'supabase'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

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

    private function ensureDefaultAppSettings(?int $userId): void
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
