<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectTaskController extends Controller
{
    public function show($id)
    {
        $projectTask = Project::where('id', $id)->latest();

        return response()->json([
            'status' => true,
            'data' => $projectTask
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:planning,running,completed,cancelled',
        ]);

        $currentUser = Auth::user();
        $task = ProjectTask::findOrFail($id);
        $nextStatus = (string) $request->status;

        $previousStatus = null;
        if ($nextStatus === 'completed') {
            $previousStatus = in_array($task->status, ['planning', 'running'], true)
                ? $task->status
                : (in_array($task->previous_status, ['planning', 'running'], true) ? $task->previous_status : 'running');
        }

        $task->update([
            'status'          => $nextStatus,
            'previous_status' => $previousStatus,
            'updated_by'      => $currentUser->id,
        ]);

        NotificationService::notifyTaskStatusChanged($task, $currentUser->id);

        return response()->json([
            'status' => true,
            'message' => 'Status task berhasil diperbarui'
        ]);
    }

    public function updateProgres($id)
    {
        $currentUser = Auth::user();
        $task = ProjectTask::findOrFail($id);
        $projectId = $task->project_id;

        $totalTasks = ProjectTask::where('project_id', $projectId)->count();
        $completedTasks = ProjectTask::where('project_id', $projectId)
            ->where('status', 'completed')
            ->count();

        $progres = ($totalTasks > 0) ? ($completedTasks / $totalTasks) * 100 : 0;

        $project = Project::find($projectId);
        $project?->update([
            'progress'   => $progres,
            'updated_by' => $currentUser->id
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Progres project diperbarui: ' . round($progres) . '%'
        ]);
    }
}
