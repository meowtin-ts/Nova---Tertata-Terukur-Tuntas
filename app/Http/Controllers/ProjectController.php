<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use App\Models\ProjectTask;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Support\MediaStorage;
use App\Services\NotificationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{

    /* =========================
        INDEX
    ========================== */
    public function index()
    {
        $breadcrumb = [
            'main' => 'Project',
            'sub'  => 'All Project'
        ];
        $statusCounts = Project::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $planing = (int) ($statusCounts['planning'] ?? 0);
        $progress = (int) ($statusCounts['running'] ?? 0);
        $done = (int) ($statusCounts['completed'] ?? 0);
        $cancelled = (int) ($statusCounts['cancelled'] ?? 0);

        $stats = [
            'planing'   => $planing,
            'running'    => $progress,
            'completed'  => $done,
            'cancelled'  => $cancelled
        ];

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);

        return view('pages.project.index', compact('breadcrumb', 'stats', 'planing', 'clients'));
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
    /* =========================
        DATATABLE
    ========================== */
    public function datatable(Request $request)
    {
        $user = Auth::user();

        $query = Project::with(['client', 'creator', 'documents']);

        if ($user->role === 'manager') {
            $teamIds = User::where('manager_id', $user->id)->pluck('id')->push($user->id);
            $query->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', fn ($tq) => $tq->whereIn('user_id', $teamIds));
            });
        } elseif ($user->role === 'staff') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('project_task', fn ($tq) => $tq->where('user_id', $user->id));
                if ($user->manager_id) {
                    $q->orWhere('created_by', $user->manager_id);
                }
            });
        }

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('project_name', $like, "%{$search}%")
                    ->orWhere('project_code', $like, "%{$search}%")
                    ->orWhere('project_type', $like, "%{$search}%")
                    ->orWhere('status', $like, "%{$search}%")
                    ->orWhere('phase', $like, "%{$search}%")
                    ->orWhereHas('client', fn($cq) => $cq->where('client_name', $like, "%{$search}%"))
                    ->orWhereHas('creator', fn($uq) => $uq->where('name', $like, "%{$search}%"));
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
            $query->orderBy('projects.created_at', $sortDir)
                  ->orderBy('projects.id', $sortDir);
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('client', fn($row) => $row->client->client_name ?? '-')
            ->addColumn('pic', fn($row) => $row->pic_internal ?? '-')
            // Kolom created_by sekarang akan mengambil nama dari relasi creator

            ->addColumn('status', fn($row) => $row->status ?? 'planning')
            ->addColumn('status_raw', fn($row) => $row->status)
            ->addColumn('created_by', fn($row) => $row->creator->name ?? '-')
            ->addColumn('phase', fn($row) => $row->phase ?? 'pra')
            ->addColumn('period', function ($row) {
                if (!$row->start_date) return '-';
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
    /* =========================
        CREATE
    ========================== */
    public function create()
    {
        $breadcrumb = [
            'main' => 'Project',
            'sub'  => 'Create'
        ];

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $staffs = User::orderBy('name')->get(['id', 'name']);

        return view('pages.project.create', compact('breadcrumb', 'clients', 'staffs'));
    }

    /* =========================
        STORE
    ========================== */

    public function store(Request $request)
    {
        $request->validate([
            'project_name' => 'required',
            'client_id'    => 'required',

            'client_documents.*.project_file' => 'nullable|file|mimes:' . MediaStorage::DOCUMENT_EXTENSIONS . '|max:10240',
            'client_documents.*.document_name' => 'nullable|string|max:255',
            'client_documents.*.document_description' => 'nullable|string|max:255',
        ]);


        return DB::transaction(function () use ($request) {
            $year = date('Y');
            $last = Project::withTrashed()
                ->whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();

            $lastNum = $last && preg_match('/(\d+)$/', (string) $last->project_code, $m) ? (int) $m[1] : 0;
            $next = $lastNum + 1;
            $projectCode = $request->filled('project_code')
                ? (string) $request->input('project_code')
                : ('PRJ-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT));

            $client = Client::findOrFail($request->client_id);
            $user = User::findOrFail(Auth::id());

            $project = Project::create([
                'project_code' => $projectCode,
                'project_name' => $request->project_name,
                'client_id'    => $request->client_id,
                'description'  => $request->description,
                'start_date'   => $request->start_date,
                'end_date'     => $request->end_date,
                'project_type' => $request->project_type,
                'priority'     => $request->priority ?? 'medium',
                'status'       => $request->input('status', 'planning'),
                'phase'        => $request->input('phase', 'pra'),
                'progress'     => (int) $request->input('progress', 0),
                'created_by'   => $user->id,
                'pic_client'   => $client->pic_name,
                'pic_internal' => $user->pic_user,
            ]);

            if ($request->has('client_tasks')) {
                foreach ($request->client_tasks as $item) {
                    if (!empty($item['nama']) || !empty($item['note'])) {
                        $task = ProjectTask::create([
                            'project_id' => $project->id,
                            'note'       => $item['note'] ?: ($item['nama'] ?? '-'),
                            'deadline'   => !empty($item['deadline']) ? $item['deadline'] : now(),
                            'status'     => 'planning',
                            'nama'       => $item['nama'] ?: ($item['note'] ?? '-'),
                            'updated_by' => $user->id,
                            'user_id'    => !empty($item['user_id']) ? $item['user_id'] : $user->id
                        ]);
                        
                        NotificationService::notifyTaskAssigned($task, $user->id);
                    }
                }
            }

            $storedDocuments = [];

            if ($request->has('client_documents')) {
                foreach ($request->client_documents as $index => $item) {

                    $file = $request->file("client_documents.$index.project_file");

                    if ($file) {
                        $docName = trim((string) ($item['document_name'] ?? ''));
                        $displayName = $docName !== '' ? $docName : $file->getClientOriginalName();
                        $path = MediaStorage::storeUploaded($file, 'documents');

                        // Jangan simpan dokumen dengan file_path kosong: gagalkan seluruh
                        // penyimpanan project supaya user tahu berkasnya tidak terunggah.
                        if (!$path) {
                            // Buang dokumen yang sudah terunggah di submit ini agar tidak yatim di bucket.
                            foreach ($storedDocuments as $storedDocument) {
                                MediaStorage::deleteStored($storedDocument, 'documents');
                            }

                            throw ValidationException::withMessages([
                                "client_documents.{$index}.project_file" => MediaStorage::uploadFailureMessage(
                                    "Dokumen \"{$displayName}\" gagal diunggah ke storage, jadi project tidak disimpan"
                                ) . ' Periksa format/ukuran berkas dan konfigurasi bucket, lalu coba lagi.',
                            ]);
                        }

                        $storedDocuments[] = $path;

                        ProjectDocument::create([
                            'project_id'  => $project->id,
                            'name'        => $displayName,
                            'description' => $item['document_description'] ?? null,
                            'file_path'   => $path,
                        ]);
                    }
                }
            }


            NotificationService::notifyProjectCreated($project, $user->id);

            return redirect()->route('project.index')->with('success', 'Project dan Dokumen berhasil disimpan!');
        });
    }


    /* =========================
        EDIT
    ========================== */
    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $clients = Client::active()->orderBy('client_name')->get(['id', 'client_name']);
        $tasks = ProjectTask::where('project_id', $id)->get();
        $documents = ProjectDocument::where('project_id', $id)->get();

        $breadcrumb = [
            'main' => 'Project',
            'sub'  => 'Edit'
        ];
        $staffs = User::orderBy('name')->get(['id', 'name']);

        return view('pages.project.edit', compact('breadcrumb', 'project', 'clients', 'tasks', 'documents', 'staffs'));
    }

    /* =========================
        DOWLOAD FILE 
    ========================== */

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

    /* =========================
        DELETE FILE 
    ========================== */

    public function deleteDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);
        $document->delete();

        return response()->json(['message' => 'File berhasil dihapus']);
    }

    /* =========================
        DETAIL
    ========================== */
    public function show(Request $request, $id)
    {
        $currentUser = Auth::user();
        $project = Project::with([
            'client',
            'minutesOfMeetings',
            'documents',
        ])->findOrFail($id);

        if ($currentUser->role == 'manager' || $currentUser->role == 'admin') {
            $tasks = ProjectTask::with(['user', 'updater'])->where('project_id', $id)->get();
        } else {
            $tasks = ProjectTask::with(['user', 'updater'])->where('project_id', $id)->where('user_id', $currentUser->id)->get();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'project' => $project,
                'tasks'   => $tasks,
            ]);
        }

        $breadcrumb = [
            'main' => 'Project',
            'sub' => 'Detail'
        ];

        return view('pages.project.show', compact('project', 'tasks', 'breadcrumb'));
    }

    /* =========================
        UPDATE
    ========================== */
    public function update(Request $request, $id)
    {
        $request->validate([
            'project_name' => 'required|string|max:255',
            'client_id'    => 'required|exists:clients,id',
            'progress'     => 'nullable|integer|min:0|max:100',
            'client_document.*.project_file' => 'nullable|file|mimes:' . MediaStorage::DOCUMENT_EXTENSIONS . '|max:10240',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $project = Project::findOrFail($id);
            $user = User::findOrFail(Auth::id());

            $updateData = $request->only([
                'project_name',
                'client_id',
                'project_type',
                'priority',
                'status',
                'phase',
                'progress',
                'start_date',
                'end_date',
                'description'
            ]);
            if (array_key_exists('progress', $updateData) && ($updateData['progress'] === null || $updateData['progress'] === '')) {
                unset($updateData['progress']);
            }
            $updateData['updated_by'] = $user->id;

            $project->update($updateData);

            $storedDocuments = [];

            if ($request->has('client_document')) {
                foreach ($request->client_document as $index => $item) {
                    $docName = trim((string) ($item['document_name'] ?? ''));
                    $data = [
                        'project_id'  => $project->id,
                        'description' => $item['description_document'] ?? null,
                        'name'        => $docName,
                    ];

                    if (isset($item['project_file']) && $item['project_file'] instanceof UploadedFile) {
                        $file = $item['project_file'];

                        if ($data['name'] === '') {
                            $data['name'] = $file->getClientOriginalName();
                        }

                        $path = MediaStorage::storeUploaded($file, 'documents');

                        if (!$path) {
                            // Buang dokumen yang sudah terunggah di submit ini agar tidak yatim di bucket.
                            foreach ($storedDocuments as $storedDocument) {
                                MediaStorage::deleteStored($storedDocument, 'documents');
                            }

                            throw ValidationException::withMessages([
                                "client_document.{$index}.project_file" => MediaStorage::uploadFailureMessage(
                                    "Dokumen \"{$data['name']}\" gagal diunggah ke storage, jadi perubahan project tidak disimpan"
                                ) . ' Periksa format/ukuran berkas dan konfigurasi bucket, lalu coba lagi.',
                            ]);
                        }

                        $storedDocuments[] = $path;
                        $data['file_path'] = $path;
                    }

                    if (!empty($item['id'])) {
                        if ($data['name'] === '') {
                            unset($data['name']);
                        }
                        $document = ProjectDocument::where('project_id', $project->id)->find($item['id']);
                        if ($document) {
                            $document->update($data);
                        }
                    } elseif (!empty($data['file_path'])) {
                        ProjectDocument::create($data);
                    }
                }
            }

            if ($request->has('client_tasks')) {
                foreach ($request->client_tasks as $taskItem) {
                    if (empty($taskItem['id']) && empty($taskItem['nama']) && empty($taskItem['note'])) continue;

                    $existingTask = null;
                    if (!empty($taskItem['id'])) {
                        $existingTask = ProjectTask::find($taskItem['id']);
                    }

                    $nextTaskStatus = $taskItem['status'] ?? ($existingTask->status ?? 'planning');
                    $prevTaskStatus = null;
                    if ($nextTaskStatus === 'completed') {
                        $prevTaskStatus = ($existingTask && in_array($existingTask->status, ['planning', 'running'], true))
                            ? $existingTask->status
                            : (in_array($existingTask?->previous_status, ['planning', 'running'], true) ? $existingTask->previous_status : 'running');
                    }

                    $taskPayload = [
                        'project_id'      => $project->id,
                        'note'            => !empty($taskItem['note']) ? $taskItem['note'] : ($taskItem['nama'] ?? ($existingTask->note ?? '-')),
                        'deadline'        => !empty($taskItem['deadline']) ? $taskItem['deadline'] : ($existingTask->deadline ?? now()),
                        'status'          => $nextTaskStatus,
                        'previous_status' => $prevTaskStatus,
                        'nama'            => !empty($taskItem['nama']) ? $taskItem['nama'] : ($taskItem['note'] ?? ($existingTask->nama ?? '-')),
                        'updated_by'      => $user->id,
                        'user_id'         => !empty($taskItem['user_id']) ? $taskItem['user_id'] : ($existingTask->user_id ?? $user->id)
                    ];

                    if (!empty($taskItem['id'])) {
                        $existingTask = ProjectTask::find($taskItem['id']);
                        $oldUserId = $existingTask?->user_id;
                        $task = ProjectTask::updateOrCreate(['id' => $taskItem['id']], $taskPayload);
                        
                        // Notify if assignee changed
                        if ($task->user_id && $task->user_id != $oldUserId) {
                            NotificationService::notifyTaskAssigned($task, $user->id);
                        }
                    } else {
                        $task = ProjectTask::create($taskPayload);
                        NotificationService::notifyTaskAssigned($task, $user->id);
                    }
                }
            }

            NotificationService::notifyProjectUpdated($project, $user->id);

            return redirect()->route('project.index')->with('success', 'Project berhasil diperbarui!');
        });
    }

    /* =========================
        DELETE
    ========================== */
    public function destroy(Request $request, $id)
    {
        Project::findOrFail($id)->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Project berhasil dihapus'
            ]);
        }

        return redirect()->route('project.index')->with('success', 'Project berhasil dihapus');
    }
}
