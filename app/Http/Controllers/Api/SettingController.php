<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreAppSettingRequest;
use App\Http\Requests\Settings\UpdateAppSettingRequest;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\Models\AppSetting;
use App\Services\SettingService;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService
    ) {}

    public function index(Request $request, SupabaseService $supabase): JsonResponse
    {
        $data = $this->settingService->buildSettingsPageData($request->user(), $supabase);

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * GET /api/v1/settings/preferences
     */
    public function preferences(Request $request): JsonResponse
    {
        $setting = $this->settingService->getPreferences($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Preferensi pengaturan berhasil diambil.',
            'data' => $setting,
        ]);
    }

    /**
     * PUT /api/v1/settings/preferences
     */
    public function updatePreferences(UpdatePreferencesRequest $request): JsonResponse
    {
        $setting = $this->settingService->updatePreferences(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'status' => true,
            'message' => 'Preferensi pengaturan berhasil disimpan.',
            'data' => $setting,
        ]);
    }

    /**
     * DELETE /api/v1/settings/preferences
     */
    public function resetPreferences(Request $request): JsonResponse
    {
        $setting = $this->settingService->resetPreferences($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Preferensi dikembalikan ke default.',
            'data' => $setting,
        ]);
    }

    /**
     * GET /api/v1/settings/app
     */
    public function appIndex(Request $request): JsonResponse
    {
        $settings = $this->settingService->paginateAppSettings([
            'search' => $request->input('search', ''),
            'setting_group' => $request->input('setting_group'),
            'sort_dir' => $request->input('sort_dir', 'asc'),
            'per_page' => $request->input('per_page', 15),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Daftar pengaturan aplikasi berhasil diambil.',
            'data' => $settings,
        ]);
    }

    /**
     * POST /api/v1/settings/app
     */
    public function appStore(StoreAppSettingRequest $request): JsonResponse
    {
        $setting = $this->settingService->createAppSetting(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil ditambahkan.',
            'data' => $setting,
        ], 201);
    }

    /**
     * GET /api/v1/settings/app/{id}
     */
    public function appShow(int $id): JsonResponse
    {
        $setting = $this->settingService->findAppSetting($id);

        return response()->json([
            'status' => true,
            'message' => 'Detail pengaturan aplikasi berhasil diambil.',
            'data' => $setting,
        ]);
    }

    /**
     * PUT /api/v1/settings/app/{id}
     */
    public function appUpdate(UpdateAppSettingRequest $request, int $id): JsonResponse
    {
        $setting = AppSetting::findOrFail($id);
        $setting = $this->settingService->updateAppSetting(
            $setting,
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'status' => true,
            'message' => 'Pengaturan berhasil diperbarui.',
            'data' => $setting,
        ]);
    }

    /**
     * DELETE /api/v1/settings/app/{id}
     */
    public function appDestroy(int $id): JsonResponse
    {
        $setting = AppSetting::findOrFail($id);

        if (! $this->settingService->deleteAppSetting($setting)) {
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
}
