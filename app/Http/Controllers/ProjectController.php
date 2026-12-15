<?php

namespace App\Http\Controllers;

use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\MediaStorage;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function index(Request $request, ProjectService $projectService)
    {
        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'All Project',
        ];
        $indexData = $projectService->getIndexStats();
        $clients = $indexData['clients'];

        $projectFilters = [
            [
                'type' => 'select',
                'id' => 'filterProjectStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'project.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => $request->input('status', ''),
                'options' => [
                    ['value' => 'planning', 'label' => 'Perencanaan', 'i18n' => 'project.status_planning'],
                    ['value' => 'running', 'label' => 'Berjalan', 'i18n' => 'project.status_running'],
                    ['value' => 'completed', 'label' => 'Selesai', 'i18n' => 'project.status_completed'],
                    ['value' => 'cancelled', 'label' => 'Dibatalkan', 'i18n' => 'project.status_cancelled'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterProjectPhase',
                'name' => 'phase',
                'placeholder' => 'Semua Phase',
                'placeholderI18n' => 'project.all_phase',
                'searchPlaceholder' => 'Cari phase...',
                'value' => $request->input('phase', ''),
                'options' => [
                    ['value' => 'pra', 'label' => 'Pra Proyek', 'i18n' => 'project.phase_pra'],
                    ['value' => 'pelaksanaan', 'label' => 'Pelaksanaan', 'i18n' => 'project.phase_pelaksanaan'],
                    ['value' => 'pasca', 'label' => 'Pasca Proyek', 'i18n' => 'project.phase_pasca'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterProjectClient',
                'name' => 'client_id',
                'placeholder' => 'Semua Client',
                'placeholderI18n' => 'project.all_client',
                'searchPlaceholder' => 'Cari client...',
                'value' => (string) $request->input('client_id', ''),
                'options' => $clients->map(fn ($c) => [
                    'value' => (string) $c->id,
                    'label' => $c->client_name,
                ])->values()->all(),
            ],
            [
                'type' => 'date-range',
                'id' => 'filterProjectDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => $request->input('date_range', ''),
            ],
        ];

        return view('pages.project.index', [
            'breadcrumb' => $breadcrumb,
            'stats' => $indexData['stats'],
            'planing' => $indexData['planing'],
            'clients' => $clients,
            'projectFilters' => $projectFilters,
            'searchValue' => (string) $request->input('search', ''),
            'sortDir' => $this->resolveSortDir($request, 'sort', 'asc'),
        ]);
    }

    public function deleteTask($id)
    {
        try {
            $task = ProjectTask::findOrFail($id);
            $task->delete();

            return response()->json(['message' => 'Tugas berhasil dihapus']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['client', 'creator', 'documents'])->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('project_name', $like, "%{$search}%")
                    ->orWhere('project_code', $like, "%{$search}%")
                    ->orWhere('project_type', $like, "%{$search}%")
                    ->orWhere('status', $like, "%{$search}%")
                    ->orWhere('phase', $like, "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('client_name', $like, "%{$search}%"))
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', $like, "%{$search}%"));
            });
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
        if ($request->filled('project_id')) {
            $query->where('projects.id', $request->input('project_id'));
        }

        $this->applyDateRangeFilter($query, 'projects.created_at', $request->input('date_range'));

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('projects.created_at', $sortDir)->orderBy('projects.id', $sortDir);
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('client', fn ($row) => $row->client->client_name ?? '-')
            ->addColumn('pic', fn ($row) => $row->pic_internal ?? '-')
            ->addColumn('status', fn ($row) => $row->status ?? 'planning')
            ->addColumn('status_raw', fn ($row) => $row->status)
            ->addColumn('created_by', fn ($row) => $row->creator->name ?? '-')
            ->addColumn('phase', fn ($row) => $row->phase ?? 'pra')
            ->addColumn('period', function ($row) {
                if (!$row->start_date) {
                    return '-';
                }
                $start = $row->start_date ? $row->start_date->format('d M Y') : '-';
                $end = $row->end_date ? $row->end_date->format('d M Y') : '-';

                return $start . ' - ' . $end;
            })
            ->addColumn('action', function ($row) use ($user) {
                $buttons = [];
                $firstDoc = $row->documents->first();
                if ($firstDoc) {
                    $buttons[] = [
                        'type' => 'read',
                        'tag' => 'a',
                        'href' => route('project.document.download', $firstDoc->id),
                        'target' => '_blank',
                        'title' => 'Buka / Unduh File',
                        'i18n' => 'common.read_file',
                    ];
                }

                $buttons[] = [
                    'type' => 'view',
                    'class' => 'btn-show',
                    'id' => $row->id,
                    'title' => 'Lihat Detail',
                    'i18n' => 'common.view',
                ];

                if ($user->role !== 'staff') {
                    $buttons[] = [
                        'type' => 'edit',
                        'class' => 'btn-edit',
                        'id' => $row->id,
                        'title' => 'Edit',
                        'i18n' => 'common.edit',
                    ];
                    $buttons[] = [
                        'type' => 'delete',
                        'class' => 'btn-delete',
                        'id' => $row->id,
                        'title' => 'Hapus',
                        'i18n' => 'common.delete',
                    ];
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    public function create()
    {
        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Create',
        ];

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $staffs = User::orderBy('name')->get(['id', 'name', 'role']);

        return view('pages.project.create', compact('breadcrumb', 'clients', 'staffs'));
    }

    public function store(StoreProjectRequest $request, ProjectService $projectService)
    {
        $projectService->createProject($request, User::findOrFail(Auth::id()));

        return redirect()->route('project.index')->with('success', 'Project dan Dokumen berhasil disimpan!');
    }

    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $clients = Client::active()->orderBy('client_name')->get(['id', 'client_name']);
        $tasks = ProjectTask::with('assignees:id,name,role')
            ->where('project_id', $id)
            ->get()
            ->map(function ($task) {
                $task->deadline_formatted = $task->deadline ? Carbon::parse($task->deadline)->format('Y-m-d') : '';

                return $task;
            });
        $documents = ProjectDocument::where('project_id', $id)->get();
        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Edit',
        ];
        $staffs = User::orderBy('name')->get(['id', 'name', 'role']);

        return view('pages.project.edit', compact('breadcrumb', 'project', 'clients', 'tasks', 'documents', 'staffs'));
    }

    public function downloadDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);
        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
        $filename = $document->name . ($extension ? '.' . $extension : '');
        $response = MediaStorage::serveFile($document->file_path, 'documents', $filename, 0);

        if ($response) {
            return $response;
        }

        return redirect()->route('project.index')->with('error', 'File fisik tidak ditemukan.');
    }

    public function deleteDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);
        $document->delete();

        return response()->json(['message' => 'File berhasil dihapus']);
    }

    public function show(Request $request, $id)
    {
        $currentUser = Auth::user();
        $project = Project::with([
            'client',
            'minutesOfMeetings',
            'documents',
        ])->findOrFail($id);

        $tasksQuery = ProjectTask::with(['user', 'assignees:id,name,role', 'updater'])->where('project_id', $id);
        if (!in_array($currentUser->role, ['manager', 'admin'], true)) {
            $tasksQuery->where(function ($q) use ($currentUser) {
                $q->where('user_id', $currentUser->id)
                    ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $currentUser->id));
            });
        }
        $tasks = $tasksQuery->get();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'project' => $project,
                'tasks' => $tasks,
            ]);
        }

        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Detail',
        ];

        $statusColor = [
            'planning' => 'primary',
            'running' => 'info',
            'completed' => 'success',
            'cancelled' => 'danger',
        ][$project->status] ?? 'secondary';

        $kanbanColumns = collect([
            'planning' => ['label' => 'Perencanaan', 'badge' => 'badge-light-primary'],
            'running' => ['label' => 'Berjalan', 'badge' => 'badge-light-info'],
            'completed' => ['label' => 'Selesai (Done)', 'badge' => 'badge-light-success'],
            'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'badge-light-danger'],
        ])->map(function ($meta, $key) use ($tasks) {
            $colTasks = $tasks->where('status', $key)->values();

            return [
                'key' => $key,
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'tasks' => $colTasks,
                'count' => $colTasks->count(),
            ];
        })->all();

        return view('pages.project.show', compact('project', 'tasks', 'breadcrumb', 'kanbanColumns', 'statusColor'));
    }

    public function update(UpdateProjectRequest $request, $id, ProjectService $projectService)
    {
        $project = Project::findOrFail($id);
        $projectService->updateProject($request, $project, User::findOrFail(Auth::id()));

        return redirect()->route('project.index')->with('success', 'Project berhasil diperbarui!');
    }

    public function destroy(Request $request, $id)
    {
        Project::findOrFail($id)->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Project berhasil dihapus',
            ]);
        }

        return redirect()->route('project.index')->with('success', 'Project berhasil dihapus');
    }
}
