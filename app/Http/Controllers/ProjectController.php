<?php

namespace App\Http\Controllers;

use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectMember;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\Csv;
use App\Support\Xlsx;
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
            'hasErrors' => session()->has('errors'),
            'projectIndexConfigJson' => json_encode([
                'datatableUrl' => route('project.datatable'),
                'baseUrl' => url('project'),
                'documentDownloadBaseUrl' => url('project/document/download'),
                'taskBaseUrl' => url('project-task'),
                'progressBaseUrl' => url('project-progress'),
                'hasErrors' => session()->has('errors'),
            ]),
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
        $query = Project::query()
            ->select([
                'projects.id',
                'projects.project_name',
                'projects.client_id',
                'projects.status',
                'projects.phase',
                'projects.created_by',
                'projects.pic_internal',
                'projects.progress',
                'projects.end_date',
                'projects.created_at',
            ])
            ->with([
                'client:id,client_name',
                'creator:id,name',
                'documents:id,project_id',
            ])
            ->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        $query->search($search, $this->likeOperator());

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

        // Explicit whitelist so column sorting works for computed columns (client,
        // created_by) and cannot fall through to non-existent SQL columns.
        $orderableColumns = [
            'project_name' => 'projects.project_name',
            'client' => '(select client_name from clients where clients.id = projects.client_id)',
            'phase' => "case projects.phase when 'pra' then 1 when 'pelaksanaan' then 2 when 'pasca' then 3 else 4 end",
            'status_raw' => 'projects.status',
            'progress' => 'projects.progress',
            'end_date' => 'projects.end_date',
            'pic' => 'projects.pic_internal',
            'pic_internal' => 'projects.pic_internal',
            'created_by' => '(select name from users where users.id = projects.created_by)',
        ];

        $orderColumn = null;
        $orderDir = $sortDir;
        $orderInput = $request->input('order');
        if (is_array($orderInput) && isset($orderInput[0]['column'])) {
            $columnIndex = $orderInput[0]['column'];
            $columnKey = $request->input("columns.{$columnIndex}.name") ?: $request->input("columns.{$columnIndex}.data");
            if (isset($orderableColumns[$columnKey])) {
                $orderColumn = $orderableColumns[$columnKey];
                $orderDir = strtolower((string) ($orderInput[0]['dir'] ?? '')) === 'asc' ? 'asc' : 'desc';
            }
        }

        $query->orderByRaw(($orderColumn ?? 'projects.created_at') . ' ' . $orderDir);
        $query->orderBy('projects.id', $orderDir);

        return datatables()
            ->of($query)
            ->order(fn () => null)
            ->addIndexColumn()
            ->addColumn('client', fn ($row) => $row->client->client_name ?? '-')
            ->addColumn('pic', fn ($row) => $row->pic_internal ?? '-')
            ->addColumn('status', fn ($row) => $row->status ?? 'planning')
            ->addColumn('status_raw', fn ($row) => $row->status)
            ->addColumn('created_by', fn ($row) => $row->creator->name ?? '-')
            ->addColumn('phase', fn ($row) => $row->phase ?? 'pra')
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

                if ($user->hasPermission('manage_projects')) {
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

    /**
     * Export the project list (with active filters) as CSV.
     */
    public function export(Request $request)
    {
        $query = $this->projectFilterQuery($request, true);

        $isTemplate = $request->boolean('template');
        $rows = [];
        if ($isTemplate) {
            // Template uses the same column keys that import() reads.
            $headers = [
                'project_name', 'client_name', 'status', 'phase', 'priority',
                'progress', 'start_date', 'end_date', 'pic_internal',
            ];
        } else {
            $headers = [
                'No', 'Kode Project', 'Nama Project', 'Client', 'Phase', 'Status',
                'Prioritas', 'Progres (%)', 'Tanggal Mulai', 'Tenggat', 'PIC Internal', 'Dibuat Oleh',
                'Deskripsi', 'PIC Client', 'Tingkat Risiko', 'Nomor Kontrak', 'Tipe Project',
            ];
            $index = 0;
            foreach ($query->cursor() as $project) {
                $rows[] = [
                    ++$index,
                    $project->project_code,
                    $project->project_name,
                    $project->client->client_name ?? '-',
                    $project->phase ?? 'pra',
                    $project->status ?? 'planning',
                    $project->priority ?? 'medium',
                    (int) ($project->progress ?? 0),
                    $project->start_date ? $project->start_date->format('Y-m-d') : '',
                    $project->end_date ? $project->end_date->format('Y-m-d') : '',
                    $project->pic_internal ?? '',
                    $project->creator->name ?? '',
                    Xlsx::plain($project->description),
                    $project->pic_client ?? '',
                    $project->risk_level ?? '',
                    $project->contract_number ?? '',
                    $project->project_type ?? '',
                ];
            }
        }

        if ($isTemplate) {
            return Csv::download('template-import-project.csv', $headers, $rows);
        }
        if ($request->input('format') === 'csv') {
            return Csv::download('project-' . now()->format('Ymd-His') . '.csv', $headers, $rows);
        }

        return Xlsx::download('project-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    /**
     * Import projects from an uploaded CSV.
     */
    public function import(Request $request)
    {
        $error = Csv::validateUpload($request->file('file'));
        if ($error) {
            return response()->json($error, 422);
        }

        $rows = Csv::read($request->file('file'));
        if ($rows === []) {
            return response()->json([
                'status' => false,
                'message' => 'File CSV kosong atau header tidak terbaca.',
            ], 422);
        }

        $clientIds = Client::query()->get(['id', 'client_name'])
            ->mapWithKeys(fn ($c) => [mb_strtolower(trim((string) $c->client_name)) => $c->id]);

        $created = 0;
        $skipped = 0;
        $errors = [];
        $year = date('Y');
        $last = Project::withTrashed()->whereYear('created_at', $year)->orderByDesc('id')->first();
        $lastNum = $last && preg_match('/(\d+)$/', (string) $last->project_code, $m) ? (int) $m[1] : 0;

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['project_name'] ?? $row['nama_project'] ?? $row['nama'] ?? ''));
            if ($name === '') {
                $errors[] = "Baris {$line}: project_name wajib diisi.";
                $skipped++;
                continue;
            }

            $clientKey = mb_strtolower(trim((string) ($row['client_name'] ?? $row['client'] ?? '')));
            $clientId = $clientIds[$clientKey] ?? null;
            if (! $clientId) {
                $errors[] = "Baris {$line}: client_name '{$clientKey}' tidak ditemukan.";
                $skipped++;
                continue;
            }

            $status = strtolower(trim((string) ($row['status'] ?? 'planning')));
            if (! in_array($status, ['planning', 'running', 'completed', 'cancelled'], true)) {
                $status = 'planning';
            }

            $phase = strtolower(trim((string) ($row['phase'] ?? 'pra')));
            if (! in_array($phase, ['pra', 'pelaksanaan', 'pasca'], true)) {
                $phase = 'pra';
            }

            $priority = strtolower(trim((string) ($row['priority'] ?? $row['prioritas'] ?? 'medium')));
            if (! in_array($priority, ['low', 'medium', 'high'], true)) {
                $priority = 'medium';
            }

            $code = trim((string) ($row['project_code'] ?? $row['kode_project'] ?? ''));
            if ($code !== '') {
                if (Project::withTrashed()->where('project_code', $code)->exists()) {
                    $errors[] = "Baris {$line}: kode project '{$code}' sudah dipakai.";
                    $skipped++;
                    continue;
                }
            } else {
                $lastNum++;
                $code = 'PRJ-' . $year . '-' . str_pad((string) $lastNum, 3, '0', STR_PAD_LEFT);
            }

            try {
                Project::create([
                    'project_code' => $code,
                    'project_name' => $name,
                    'client_id' => $clientId,
                    'description' => $row['description'] ?? $row['deskripsi'] ?? null,
                    'start_date' => $this->parseCsvDate($row['start_date'] ?? $row['tanggal_mulai'] ?? null),
                    'end_date' => $this->parseCsvDate($row['end_date'] ?? $row['tenggat'] ?? null),
                    'status' => $status,
                    'phase' => $phase,
                    'priority' => $priority,
                    'progress' => max(0, min(100, (int) ($row['progress'] ?? $row['progres'] ?? 0))),
                    'pic_internal' => $row['pic_internal'] ?? $row['pic'] ?? null,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Baris {$line}: " . $e->getMessage();
                $skipped++;
            }
        }

        return response()->json([
            'status' => true,
            'message' => "Import project selesai: {$created} ditambahkan, {$skipped} dilewati.",
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    private function projectFilterQuery(Request $request, bool $withRelations = false)
    {
        $query = Project::query()->visibleTo(Auth::user());
        if ($withRelations) {
            $query->with(['client', 'creator']);
        }

        $search = $this->resolveSearchQuery($request);
        $query->search($search, $this->likeOperator());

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
        $query->orderBy('projects.created_at', $sortDir)->orderBy('projects.id', $sortDir);

        return $query;
    }

    private function parseCsvDate(?string $value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }

    public function create()
    {
        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Create',
        ];

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $staffs = User::orderBy('name')->get(['id', 'name', 'role']);
        $selectedStaffIds = array_map('intval', (array) old('user_ids', old('user_id') ? [old('user_id')] : []));
        $clientOptions = $this->buildOptionList($clients, 'client_name', old('client_id'));
        $priorityOptions = $this->buildFixedOptions(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'], old('priority', 'medium'));
        $staffOptions = $this->buildStaffOptions($staffs, $selectedStaffIds);

        return view('pages.project.create', compact(
            'breadcrumb',
            'clients',
            'staffs',
            'clientOptions',
            'priorityOptions',
            'staffOptions'
        ));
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
        $staffs = User::orderBy('name')->get(['id', 'name', 'role']);
        $tasks = ProjectTask::with('assignees:id,name,role')
            ->where('project_id', $id)
            ->get()
            ->map(function ($task) use ($staffs) {
                $task->deadline_formatted = $task->deadline ? Carbon::parse($task->deadline)->format('Y-m-d') : '';
                $task->staff_options = $this->buildStaffOptions($staffs, $task->assigneeIds());

                return $task;
            });
        $documents = ProjectDocument::where('project_id', $id)->get();
        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Edit',
        ];
        $clientOptions = $this->buildOptionList($clients, 'client_name', old('client_id', $project->client_id));
        $priorityOptions = $this->buildFixedOptions(
            ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'],
            old('priority', $project->priority)
        );
        $statusOptions = $this->buildFixedOptions(
            ['planning' => 'Planning', 'running' => 'Running', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
            old('status', $project->status)
        );
        $phaseOptions = $this->buildFixedOptions(
            ['pra' => 'Pra Project', 'pelaksanaan' => 'Pelaksanaan', 'pasca' => 'Pasca Project'],
            old('phase', $project->phase)
        );
        $staffOptions = $this->buildStaffOptions($staffs, []);
        $startDateValue = old('start_date', $project->start_date ? $project->start_date->format('Y-m-d') : '');
        $endDateValue = old('end_date', $project->end_date ? $project->end_date->format('Y-m-d') : '');
        $projectEditConfigJson = json_encode([
            'taskDeleteBaseUrl' => url('/project/task/delete'),
            'fileDeleteBaseUrl' => url('project/file'),
        ]);
        $hasTasks = $tasks->isNotEmpty();

        return view('pages.project.edit', compact(
            'breadcrumb',
            'project',
            'clients',
            'tasks',
            'documents',
            'staffs',
            'clientOptions',
            'priorityOptions',
            'statusOptions',
            'phaseOptions',
            'staffOptions',
            'startDateValue',
            'endDateValue',
            'projectEditConfigJson',
            'hasTasks'
        ));
    }

    public function downloadDocument($id, ProjectService $projectService)
    {
        $document = ProjectDocument::findOrFail($id);
        $response = $projectService->downloadDocument($document);

        if ($response) {
            return $response;
        }

        return redirect()->route('project.index')->with('error', 'File fisik tidak ditemukan.');
    }

    public function deleteDocument($id, ProjectService $projectService)
    {
        $document = ProjectDocument::findOrFail($id);
        $projectService->deleteDocument($document);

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

        $project->load('members.user:id,name,role,category,photo,photo_pos_x,photo_pos_y,photo_zoom');
        $members = $project->members->sortBy(fn ($m) => $m->user->name ?? '')->values();
        $memberIds = $members->pluck('user_id')->all();
        $memberUserOptions = User::query()
            ->whereNotIn('id', $memberIds !== [] ? $memberIds : [0])
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'category']);
        $memberRoleOptions = ProjectMember::PROJECT_ROLES;
        $canManageMembers = $currentUser->hasPermission('manage_project_members');

        $tasksQuery = ProjectTask::with(['user', 'assignees:id,name,role', 'updater'])->where('project_id', $id);
        if (! $currentUser->hasPermission('view_users')) {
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

        $tasksCount = $tasks->count();
        $documentsCount = $project->documents->count();
        $hasTasks = $tasks->isNotEmpty();
        $hasDocuments = $project->documents->isNotEmpty();
        $projectShowConfigJson = json_encode([
            'taskBaseUrl' => url('project-task'),
            'progressBaseUrl' => url('project-progress'),
            'membersBaseUrl' => url('project/members'),
            'projectMembersStoreUrl' => route('project.members.store', $project->id),
        ]);

        return view('pages.project.show', compact(
            'project',
            'tasks',
            'breadcrumb',
            'kanbanColumns',
            'statusColor',
            'tasksCount',
            'documentsCount',
            'hasTasks',
            'hasDocuments',
            'projectShowConfigJson',
            'members',
            'memberRoleOptions',
            'memberUserOptions',
            'canManageMembers'
        ));
    }

    private function buildOptionList($items, string $labelField, $selectedValue): array
    {
        return collect($items)->map(fn ($item) => [
            'value' => (string) $item->id,
            'label' => (string) $item->{$labelField},
            'selected' => (string) $item->id === (string) $selectedValue,
        ])->values()->all();
    }

    private function buildFixedOptions(array $options, $selectedValue): array
    {
        return collect($options)->map(fn ($label, $value) => [
            'value' => (string) $value,
            'label' => $label,
            'selected' => (string) $value === (string) $selectedValue,
        ])->values()->all();
    }

    private function buildStaffOptions($staffs, array $selectedIds): array
    {
        $selectedIds = array_map('intval', $selectedIds);

        return collect($staffs)->map(fn ($staff) => [
            'id' => $staff->id,
            'label' => $staff->name . ' (' . ($staff->role_label ?? ucfirst((string) ($staff->role ?? 'staff'))) . ')',
            'selected' => in_array((int) $staff->id, $selectedIds, true),
        ])->values()->all();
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
