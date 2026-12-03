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
        $currentUser = Auth::user();
        $task = ProjectTask::findOrFail($id);

        $task->update([
            'status'     => $request->status,
            'updated_by' => $currentUser->id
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

        Project::where('id', $projectId)->update([
            'progress'   => $progres,
            'updated_by' => $currentUser->id
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Progres project diperbarui: ' . round($progres) . '%'
        ]);
    }
}
