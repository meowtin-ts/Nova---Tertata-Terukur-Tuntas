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
        $query = Project::with(['client', 'creator', 'documents'])
            ->visibleTo($request->user());

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->search($search, $this->likeOperator());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('phase')) {
            $query->where('phase', $request->input('phase'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }

        $this->applyDateRangeFilter($query, 'projects.created_at', $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request, 'sort_dir', 'desc');
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));

        $projects = $query
            ->orderBy('projects.created_at', $sortDir)
            ->orderBy('projects.id', $sortDir)
            ->paginate($perPage);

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
