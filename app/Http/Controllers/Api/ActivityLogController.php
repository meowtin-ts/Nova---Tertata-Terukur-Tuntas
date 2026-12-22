<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only JSON access to the append-only activity log.
 *
 * The same rules as the web module apply: only roles with view_activity_logs may read
 * (ActivityLogPolicy::viewAny), managers only see their own team through the
 * ``visibleTo`` model scope, and staff get 403.
 */
class ActivityLogController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService
    ) {}

    /**
     * GET /api/v1/activity-logs
     */
    public function index(Request $request): JsonResponse
    {
        if (Gate::forUser($request->user())->denies('viewAny', ActivityLog::class)) {
            return $this->denied();
        }

        $logs = $this->activityLogService->paginate($request->user(), [
            'search' => $request->input('search', ''),
            'user_id' => $request->input('user_id'),
            'module' => $request->input('module'),
            'action' => $request->input('action'),
            'date_range' => $request->input('date_range'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $request->input('per_page', 15),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Daftar activity log berhasil diambil.',
            'data' => $logs,
        ]);
    }

    /**
     * GET /api/v1/activity-logs/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $log = $this->activityLogService->find($id);

        if (Gate::forUser($request->user())->denies('view', $log)) {
            return $this->denied();
        }

        $locale = $this->activityLogService->resolveActiveLocale($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Detail activity log berhasil diambil.',
            'data' => $this->activityLogService->formatDetail($log, $locale),
        ]);
    }

    private function denied(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => 'Anda tidak memiliki akses ke activity log ini.',
        ], 403);
    }
}
