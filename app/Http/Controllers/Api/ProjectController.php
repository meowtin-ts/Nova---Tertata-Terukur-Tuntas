<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $projects = Project::with(['client', 'creator', 'documents'])
            ->visibleTo($request->user())
            ->latest('created_at')
            ->paginate(15);

        return response()->json([
            'status' => true,
            'data' => $projects,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $project = Project::with(['client', 'creator', 'documents', 'project_task.assignees'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $project,
        ]);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projectService->createProject($request, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Project berhasil dibuat.',
            'data' => $project,
        ], 201);
    }

    public function update(UpdateProjectRequest $request, int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $updated = $this->projectService->updateProject($request, $project, $request->user());

        return response()->json([
            'status' => true,
            'message' => 'Project berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->delete();

        return response()->json([
            'status' => true,
            'message' => 'Project berhasil dihapus.',
        ]);
    }
}
