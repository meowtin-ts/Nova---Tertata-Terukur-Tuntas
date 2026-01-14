<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

    /* =========================
       DATATABLE
    ========================== */
    public function datatable(Request $request)
    {
        Auth::id();
        $projects = Project::with('client')->where('created_by', auth::id())->latest();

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

        $clients = Client::get();

        return view('pages.project.create', compact('breadcrumb', 'clients'));
    }

    /* =========================
       STORE
    ========================== */

    public function store(Request $request)
    {
        Auth::id();
        $request->validate([
            'project_name' => 'required',
            'client_id'    => 'required|exists:clients,id',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date|after_or_equal:start_date',
        ]);

        DB::transaction(function () use ($request) {

            $year = now()->year;

            $last = Project::withTrashed()
                ->whereYear('created_at', $year)
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $next = $last
                ? ((int) substr($last->project_code, -3)) + 1
                : 1;

                
            $projectCode = 'PRJ-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);

            Project::create([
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
                'created_by' => auth::id(),
            ]);
        });


        return redirect()
            ->route('project.index')
            ->with('success', 'Project berhasil dibuat');
    }

    /* =========================
       DETAIL
    ========================== */
    public function show($id)
    {
        $project = Project::with([
            'client',
            'minutesOfMeetings',
            'documents'
        ])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $project
        ]);
    }

    public function edit($id)
    {
        $project = Project::findOrFail($id);
        $clients = Client::active()->get();

        $breadcrumb = [
            'main' => 'Project',
            'sub'  => 'Edit'
        ];

        return view('pages.project.edit', compact('breadcrumb', 'project', 'clients'));
    }

    public function update(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        $request->validate([
            'project_name' => 'required',
            'client_id'    => 'required|exists:clients,id',
            'end_date'     => 'nullable|after_or_equal:start_date',
        ]);

        $project->update([
            'project_name' => $request->project_name,
            'client_id'    => $request->client_id,
            'project_type' => $request->project_type,
            'priority'     => $request->priority,
            'status'       => $request->status,
            'phase'        => $request->phase,
            'start_date'   => $request->start_date,
            'end_date'     => $request->end_date,
            'description'  => $request->description,
            // 'updated_by'   => auth()->id()
        ]);

        return redirect()
            ->route('project.index')
            ->with('success', 'Project berhasil diperbarui');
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
