<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use App\Models\project_tasks;
use App\Models\ProjectDocument;
use App\Models\User;
use Exception;
use Illuminate\Console\View\Components\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;

use function Symfony\Component\Clock\now;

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
        $planing = Project::where('status', 'planning')->count();
        $progress = Project::where('status', 'running')->count();
        $done = Project::where('status', 'completed')->count();
        $cancelled = Project::where('status', 'cancelled')->count();

        $stats = [
            'planing'   => $planing,
            'running'    => $progress,
            'completed'  => $done,
            'cancelled'  => $cancelled
        ];

        return view('pages.project.index', compact('breadcrumb', 'stats', 'planing'));
    }

    public function deleteTask($id)
    {
        try {
            $task = project_tasks::findOrFail($id);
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
        $query = Project::with('client');

        if ($user->role === 'manager') {
            $query->where('created_by', $user->id);
        } elseif ($user->role === 'staff') {
            $query->where('created_by', $user->manager_id);
        }
        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('client', fn($row) => $row->client->client_name ?? '-')
            ->addColumn('status', function ($row) {
                return '<span class="badge badge-light-primary">' . $row->status_label . '</span>';
            })
            ->addColumn('phase', fn($row) => $row->phase_label)
            ->addColumn('period', function ($row) {
                if (!$row->start_date) return '-';
                $start = $row->start_date ? $row->start_date->format('d M Y') : '-';
                $end = $row->end_date ? $row->end_date->format('d M Y') : '-';
                return $start . ' - ' . $end;
            })
            ->addColumn('action', function ($row) use ($user) {
                $btn = ' <button class="btn btn-icon btn-sm btn-light-info btn-show" data-id="' . $row->id . '">
                        <i class="ki-solid ki-eye fs-5"></i>
                    </button>';

                if ($user->role !== 'staff') {
                    $btn .= ' <button class="btn btn-icon btn-sm btn-light-primary btn-edit" data-id="' . $row->id . '">
                            <i class="ki-solid ki-pencil fs-5"></i>
                        </button>
                        <button class="btn btn-icon btn-sm btn-light-danger btn-delete" data-id="' . $row->id . '">
                            <i class="ki-solid ki-trash fs-5"></i>
                        </button>';
                }
                return $btn;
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

        $clients = Client::all();

        $staffs = collect();

        if (Auth::user()->role === 'manager') {
            $staffs = User::where('role', 'staff')
                ->where('manager_id', Auth::user()->id)
                ->get();
        }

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

            'client_documents.*.project_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
            'client_documents.*.document_name' => 'nullable|string|max:255',
            'client_documents.*.document_description' => 'nullable|string|max:255',
        ]);


        return DB::transaction(function () use ($request) {
            $year = date('Y');
            $last = Project::withTrashed()
                ->whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();

            $next = $last ? ((int) substr($last->project_code, -3)) + 1 : 1;
            $projectCode = 'PRJ-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);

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
                'status'       => 'planning',
                'phase'        => 'pra',
                'created_by'   => $user->id,
                'pic_client'   => $client->pic_name,
                'pic_internal' => $user->pic_user,
            ]);

            if ($request->has('client_tasks')) {
                foreach ($request->client_tasks as $item) {
                    if (!empty($item['note'])) {
                        project_tasks::create([
                            'project_id' => $project->id,
                            'note'       => $item['note'],
                            'deadline'   => $item['deadline'] ?? now(),
                            'status'     => 'planning',
                            'nama'       => $item['nama'],
                            'updated_by' => $user->id,
                            'user_id' => $item['user_id']
                        ]);
                    }
                }
            }

            if ($request->has('client_documents')) {
                foreach ($request->client_documents as $index => $item) {

                    $file = $request->file("client_documents.$index.project_file");

                    if ($file) {

                        ProjectDocument::create([
                            'project_id'  => $project->id,
                            'name'        => $item['document_name'],
                            'description' => $item['document_description'],
                            'file_path'   => $file->store('documents', 'public')
                        ]);
                    }
                }
            }


            return redirect()->route('project.index')->with('success', 'Project dan Dokumen berhasil disimpan!');
        });
    }


    /* =========================
        EDIT
    ========================== */
    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $clients = Client::active()->get();
        $tasks = project_tasks::where('project_id', $id)->get();
        $documents = ProjectDocument::where('project_id', $id)->get();

        $breadcrumb = [
            'main' => 'Project',
            'sub'  => 'Edit'
        ];
        $staffs = collect();

        if (Auth::user()->role === 'manager') {
            $staffs = User::where('role', 'staff')
                ->where('manager_id', Auth::user()->id)
                ->get();
        }

        return view('pages.project.edit', compact('breadcrumb', 'project', 'clients', 'tasks', 'documents', 'staffs'));
    }

    /* =========================
        DOWLOAD FILE 
    ========================== */

    public function downloadDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);
        $fullPath = storage_path('app/public/' . $document->file_path);

        if (file_exists($fullPath)) {
            return response()->download($fullPath);
        }

        return redirect()->route('project.index')->with('error', 'File fisik tidak ditemukan.');
    }

    /* =========================
        DELETE FILE 
    ========================== */

    public function deleteDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);

        $fullPath = storage_path('app/public/' . $document->file_path);

        if (file_exists($fullPath)) {
            unlink($fullPath);
        }

        $document->delete();

        return response()->json(['message' => 'File berhasil dihapus']);
    }

    /* =========================
        DETAIL
    ========================== */
    public function show($id)
    {
        $currentUser = Auth::user();
        $project = Project::with([
            'client',
            'minutesOfMeetings',
            'documents',
            'project_task'
        ])->findOrFail($id);

        if ($currentUser->role == 'manager' || $currentUser->role == 'admin') {
            $tasks = project_tasks::with(['user', 'updater'])->where('project_id', $id)->get();
        } else {

            $tasks = project_tasks::with(['user', 'updater'])->where('project_id', $id)->where('user_id', $currentUser->id)->where('status', '!=', 'completed')->get();
        }

        return response()->json([
            'status'  => true,
            'project' => $project,
            'tasks'   => $tasks
        ]);
    }

    /* =========================
        UPDATE
    ========================== */
    public function update(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $project = Project::findOrFail($id);
            $user = User::findOrFail(Auth::id());

            $project->update($request->only([
                'project_name',
                'client_id',
                'project_type',
                'priority',
                'status',
                'phase',
                'start_date',
                'end_date',
                'description'
            ]));

            if ($request->has('client_document')) {
                foreach ($request->client_document as $item) {
                    $data = [
                        'project_id'  => $project->id,
                        'description' => $item['description_document'],
                        'name'        => $item['document_name']
                    ];

                    if (isset($item['project_file']) && $item['project_file'] instanceof UploadedFile) {
                        $file = $item['project_file'];
                        $path = $file->store('documents', 'public');

                        $data['file_path'] = $path;
                    }

                    if (!empty($item['id'])) {
                        ProjectDocument::where('id', $item['id'])->update($data);
                    } elseif (isset($data['name'])) {
                        ProjectDocument::create($data);
                    }
                }
            }

            if ($request->has('client_tasks')) {
                foreach ($request->client_tasks as $taskItem) {
                    if (empty($taskItem['id']) && empty($taskItem['note'])) continue;

                    // 1. Cari data lama jika ada ID
                    $existingTask = null;
                    if (!empty($taskItem['id'])) {
                        $existingTask = project_tasks::find($taskItem['id']);
                    }

                    project_tasks::updateOrCreate(
                        ['id' => $taskItem['id'] ?? null],
                        [
                            'project_id' => $project->id,
                            'note'       => $taskItem['note'],
                            'deadline'   => $taskItem['deadline'] ?? now(),

                            // 2. LOGIKA STATUS: 
                            // Jika ada di request (dari input), pakai itu.
                            // Jika tidak ada tapi data lama ada, pakai status lama.
                            // Jika benar-benar baru, baru set 'planning'.
                            'status'     => $taskItem['status'] ?? ($existingTask->status ?? 'planning'),

                            'nama'       => $taskItem['nama'],
                            'updated_by' => $user->id,
                            'user_id'    => $taskItem['user_id'] ?? ($existingTask->user_id ?? null)
                        ]
                    );
                }
            }

            return redirect()->route('project.index')->with('success', 'Project updated successfully');
        });
    }

    /* =========================
        DELETE
    ========================== */
    public function destroy($id)
    {
        Project::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Project berhasil dihapus'
        ]);
    }
}
