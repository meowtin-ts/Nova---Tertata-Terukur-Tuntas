<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
}
