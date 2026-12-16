<?php

namespace App\Http\Controllers;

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
        $task = ProjectTask::with('project')->findOrFail($id);

        if (Gate::denies('toggleTarget', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah target tugas ini.',
            ], 403);
        }

        return response()->json(
            $dashboardService->toggleTargetTask($currentUser, $task, $request->boolean('completed'))
        );
    }
}
