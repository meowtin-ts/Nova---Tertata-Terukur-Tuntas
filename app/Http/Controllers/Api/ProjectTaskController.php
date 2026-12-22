<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\UpdateProjectTaskStatusRequest;
use App\Models\ProjectTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectTaskController extends Controller
{
    public function updateStatus(UpdateProjectTaskStatusRequest $request, int $id): JsonResponse
    {
        $task = ProjectTask::findOrFail($id);
        $task->update([
            'status' => $request->validated('status'),
        ]);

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

    public function updateProgress(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $task = ProjectTask::findOrFail($id);
        $task->update([
            'progress' => $validated['progress'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Progress task berhasil diperbarui.',
            'data' => $task->fresh(),
        ]);
    }
}
