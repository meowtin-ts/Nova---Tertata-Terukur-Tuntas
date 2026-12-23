<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboardService)
    {
        return view('pages.dashboard.index', $dashboardService->buildDashboardData(Auth::user()));
    }

    public function toggleTargetTask(Request $request, $id, DashboardService $dashboardService)
    {
        $currentUser = Auth::user();

        if (! $currentUser->hasPermission('manage_tasks')) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki izin mengubah target.',
            ], 403);
        }

        if ($request->input('target_type') === 'project') {
            $project = Project::findOrFail($id);
            $isVisible = Project::query()
                ->visibleTo($currentUser)
                ->whereKey($project->id)
                ->exists();

            if (!$isVisible) {
                return response()->json([
                    'status' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah target project ini.',
                ], 403);
            }

            $result = $dashboardService->toggleTargetProject($currentUser, $project, $request->boolean('completed'));

            return response()->json($result, ($result['status'] ?? false) ? 200 : 422);
        }

        $task = ProjectTask::with('project')->findOrFail($id);

        if (Gate::denies('toggleTarget', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah target tugas ini.',
            ], 403);
        }

        $result = $dashboardService->toggleTargetTask($currentUser, $task, $request->boolean('completed'));

        return response()->json($result, ($result['status'] ?? false) ? 200 : 422);
    }
}
