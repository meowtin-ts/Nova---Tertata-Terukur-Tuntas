<?php

namespace App\Http\Controllers;

use App\Http\Requests\Project\UpdateProjectTaskStatusRequest;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ProjectTaskController extends Controller
{
    public function updateStatus(UpdateProjectTaskStatusRequest $request, $id)
    {
        $currentUser = Auth::user();
        $task = ProjectTask::findOrFail($id);

        if (Gate::forUser($currentUser)->denies('update', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah tugas ini.'
            ], 403);
        }

        $nextStatus = (string) $request->validated('status');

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

        if (Gate::forUser($currentUser)->denies('update', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah tugas ini.'
            ], 403);
        }

        $projectId = $task->project_id;

        $totalTasks = ProjectTask::where('project_id', $projectId)->count();
        $completedTasks = ProjectTask::where('project_id', $projectId)
            ->where('status', 'completed')
            ->count();

        $progres = ($totalTasks > 0) ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $project = Project::find($projectId);
        if ($project) {
            $updateData = [
                'progress'   => $progres,
                'updated_by' => $currentUser->id,
            ];

            if ($totalTasks > 0) {
                if ($progres === 100 && $project->status !== 'cancelled') {
                    $updateData['status'] = 'completed';
                } elseif ($progres < 100 && $project->status === 'completed') {
                    $updateData['status'] = 'running';
                }
            }

            $project->update($updateData);
        }

        return response()->json([
            'status' => true,
            'progress' => $progres,
            'project_status' => $project?->status,
            'message' => 'Progres project diperbarui: ' . $progres . '%'
        ]);
    }
}
