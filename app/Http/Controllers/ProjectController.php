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

        return view('pages.project.index', compact('breadcrumb'));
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
        Auth::id();
        $projects = Project::with('client')->latest();

        return datatables()
            ->of($projects)
            ->addIndexColumn()
            ->addColumn('client', fn($row) => $row->client->client_name ?? '-')
            ->addColumn('status', function ($row) {
                return '<span class="badge badge-light-primary">'
                    . $row->status_label .
                    '</span>';
            })
            ->addColumn('phase', fn($row) => $row->phase_label)
            ->addColumn('period', function ($row) {
                if (!$row->start_date) return '-';
                return $row->start_date->format('d M Y')
                    . ' - ' .
                    optional($row->end_date)->format('d M Y');
            })
            ->addColumn('action', function ($row) {
                return '    
                    <button class="btn btn-icon btn-sm btn-light-info btn-show"
                            data-id="' . $row->id . '">
                            
                        <i class="ki-solid ki-eye fs-5"></i>
                    </button>

                    <button class="btn btn-icon btn-sm btn-light-primary btn-edit"
                            data-id="' . $row->id . '">
                        <i class="ki-solid ki-pencil fs-5"></i>
                    </button>

                    <button class="btn btn-icon btn-sm btn-light-danger btn-delete"
                            data-id="' . $row->id . '">
                        <i class="ki-solid ki-trash fs-5"></i>
                    </button>
                ';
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

        return view('pages.project.create', compact('breadcrumb', 'clients'));
    }

    /* =========================
       STORE
    ========================== */

    public function store(Request $request)
    {
        $request->validate([
            'project_name' => 'required',
            'client_id'    => 'required',
            'file_attachment' => 'nullable|mimes:pdf,doc,docx,xls,xlsx|max:10240',
            'client_documents.*.project_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        return DB::transaction(function () use ($request) {
            $year = now()->year;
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
                            'status'     => 'active',
                        ]);
                    }
                }
            }

            if ($request->has('client_documents')) {
                foreach ($request->client_documents as $item) {
                    if (isset($item['project_file']) && $item['project_file'] instanceof \Illuminate\Http\UploadedFile) {
                        $file = $item['project_file'];
                        $originalName = $file->getClientOriginalName();
                        $fileName = time() . '_' . $originalName;

                        $path = $file->storeAs('documents', $fileName, 'public');

                        ProjectDocument::create([
                            'project_id' => $project->id,
                            'name'       => $originalName,
                            'file_path'  => $path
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

        return view('pages.project.edit', compact('breadcrumb', 'project', 'clients', 'tasks', 'documents'));
    }

    /* =========================
       DOWLOAD FILE 
    ========================== */

    public function downloadDocument($id)
    {
        $document = ProjectDocument::findOrFail($id);

        $fullPath = storage_path('app/public/' . $document->file_path);

        if (file_exists($fullPath)) {
            return response()->download($fullPath, $document->name);
        }

        return back()->with('error', 'File fisik tidak ditemukan.');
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

        return back()->with('success', 'File berhasil dihapus.');
    }

    /* =========================
       DETAIL
    ========================== */
    public function show($id)
    {
        $project = Project::with([
            'client',
            'minutesOfMeetings',
            'documents',
            'project_task'
        ])->findOrFail($id);


        $tasks = project_tasks::where('project_id', $id)->get();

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
        // 1. Validasi (Pastikan mendukung array)
        $request->validate([
            'client_document.*.project_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $project = Project::findOrFail($id);
            $project->update($request->all());

            if ($request->has('client_document')) {
                $documentsData = $request->client_document;

                $keptIds = collect($documentsData)->pluck('id')->filter()->toArray();
                ProjectDocument::where('project_id', $id)->whereNotIn('id', $keptIds)->delete();

                foreach ($documentsData as $item) {
                    $data = [
                        'project_id'  => $id,
                        'description' => $item['description'] ?? null,
                    ];

                    
                    if (isset($item['project_file']) && $item['project_file'] instanceof UploadedFile) {
                        $file = $item['project_file'];
                        $fileName = time() . '_' . $file->getClientOriginalName();
                        $filePath = $file->storeAs('projects', $fileName, 'public');

                        $data['name'] = $file->getClientOriginalName();
                        $data['file_path'] = $filePath;
                    }
                    
                    if (empty($item['id']) && !isset($data['name'])) {
                        continue;
                    }

                    ProjectDocument::updateOrCreate(
                        ['id' => $item['id'] ?? null],
                        $data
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
