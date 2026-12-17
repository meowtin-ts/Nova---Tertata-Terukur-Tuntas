<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProjectTask;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $this->dashboardService->buildDashboardData($request->user());

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function toggleTargetTask(Request $request, int $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $completed = $request->boolean('completed');

        $result = $this->dashboardService->toggleTargetTask($request->user(), $task, $completed);

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }
}
