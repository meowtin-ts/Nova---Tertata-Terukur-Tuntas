<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\UpdateProjectTaskStatusRequest;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectTaskController extends Controller
{
    public function updateStatus(UpdateProjectTaskStatusRequest $request, int $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);

        if (Gate::forUser($request->user())->denies('update', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah tugas ini.',
            ], 403);
        }

        $currentUser = $request->user();
        $nextStatus = (string) $request->validated('status');

        $previousStatus = null;
        if ($nextStatus === 'completed') {
            $previousStatus = in_array($task->status, ['planning', 'running'], true)
                ? $task->status
                : (in_array($task->previous_status, ['planning', 'running'], true) ? $task->previous_status : 'running');
        }

        $task->update([
            'status' => $nextStatus,
            'previous_status' => $previousStatus,
            'updated_by' => $currentUser->id,
        ]);

        NotificationService::notifyTaskStatusChanged($task, $currentUser->id);

        return response()->json([
            'status' => true,
            'message' => 'Status task berhasil diperbarui.',
            'data' => $task->fresh(),
        ]);
    }

    /**
     * DELETE /api/v1/project-tasks/{id} (manage_projects, sama seperti web).
     */
    public function destroy(int $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $task->delete();

        return response()->json([
            'status' => true,
            'message' => 'Tugas berhasil dihapus.',
        ]);
    }

    /**
     * PUT /api/v1/project-tasks/{id}/progress (sama seperti web /project-progress/{id}):
     * hitung ulang progres project dari jumlah task yang selesai.
     */
    public function updateProgress(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $task = ProjectTask::findOrFail($id);

        if (Gate::forUser($request->user())->denies('update', $task)) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah tugas ini.',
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
                'progress' => $progres,
                'updated_by' => $request->user()->id,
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
            'message' => 'Progres project diperbarui: ' . $progres . '%',
            'data' => $task->fresh(),
        ]);
    }
}
