<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;

class MinutesOfMeetingController extends Controller
{
    /* =========================
    INDEX
    ========================== */
    public function index(Request $request)
{
    $breadcrumb = [
        'main' => 'MoM',
        'sub'  => 'Minutes of Meeting'
    ];

    $query = MinutesOfMeeting::with('project');

    if ($request->filled('project_id')) {
        $query->where('project_id', $request->project_id);
    }

    if ($request->filled('date_range')) {
        $dates = explode(' to ', $request->date_range);
        
        if (count($dates) === 2) {
            $startDate = $dates[0];
            $endDate = $dates[1];
            
            $query->whereBetween('meeting_date', [$startDate, $endDate]);
        }
    }

    $items = $query
        ->latest()
        ->get()
        ->groupBy(function ($mom) {
            return \Carbon\Carbon::parse($mom->created_at)->format('Y-m');
        });

    $projects = Project::orderBy('project_name')->get();

    return view('pages.minutes-of-meeting.index', compact(
        'breadcrumb',
        'items',
        'projects'
    ));
}




    /* =========================
       CREATE
    ========================== */
    public function create()
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Minutes of Meeting'
        ];

        $projects = Project::orderBy('project_name')->get();
        

        return view('pages.minutes-of-meeting.create', compact('breadcrumb', 'projects'));
    }

    /* =========================
       STORE
    ========================== */
    public function store(Request $request)
{
    $request->validate([
        'meeting_datetime' => 'required|date',
        'project_id'       => 'required|exists:projects,id',
        'topic'            => 'required|string|max:255',
    ]);

    DB::transaction(function () use ($request) {
        $datetime = $request->meeting_datetime;
        $meetingDate = date('Y-m-d', strtotime($datetime));
        $meetingTime = date('H:i:s', strtotime($datetime));

        $participants = trim(strip_tags(str_replace('</li>', ', ', $request->participants)), ', ');
        $discussion   = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], $request->discussion_result)));
        $note         = trim(strip_tags($request->attachments_note));

        $cleanDevTasks = collect($request->developer_tasks ?? [])->map(function($task) {
            return array_map(fn($v) => is_string($v) ? strip_tags($v) : $v, $task);
        })->toArray();

        $cleanClientTasks = collect($request->client_tasks ?? [])->map(function($task) {
            return array_map(fn($v) => is_string($v) ? strip_tags($v) : $v, $task);
        })->toArray();

        $attachmentFiles = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->storeAs('minutes-of-meeting', $filename, 'public');
                $attachmentFiles[] = $filename;
            }
        }

        MinutesOfMeeting::create([
            'project_id'        => $request->project_id,
            'meeting_date'      => $meetingDate,
            'meeting_time'      => $meetingTime,
            'location'          => $request->location,
            'topic'             => $request->topic,
            'participants'      => $participants,
            'discussion_result' => $discussion,
            'developer_tasks'   => json_encode($cleanDevTasks),
            'client_tasks'      => json_encode($cleanClientTasks),
            'attachments'       => json_encode($attachmentFiles),
            'note'              => $note,
            'created_by'        => auth()->id(),
        ]);
    });

    return redirect()
        ->route('minutes-of-meeting.index')
        ->with('success', 'Minutes of Meeting berhasil disimpan');
}

    /* =========================
       SHOW (VIEW DETAIL)
    ========================== */
    public function show($id)
{
    $mom = MinutesOfMeeting::with('project')->findOrFail($id);

    return response()->json([
        'status' => true,
        'data' => [
            'id'                => $mom->id,
            'project_name'      => $mom->project->project_name ?? '-',
            'meeting_date'      => $mom->meeting_date,
            'meeting_time'      => $mom->meeting_time,
            'location'          => $mom->location,
            'topic'             => $mom->topic,
            'participants'      => $mom->participants,
            'discussion_result' => $mom->discussion_result,
            'client_tasks'      => $mom->client_tasks,    
            'developer_tasks'   => $mom->developer_tasks, 
            'note'              => $mom->note,
            'attachments'       => $mom->attachments,
        ]
    ]);
}


    /* =========================
       EDIT
    ========================== */
    public function edit($id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $projects = Project::all();
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Edit Minutes of Meeting'
        ];

        return view('pages.minutes-of-meeting.edit', compact('mom', 'projects', 'breadcrumb'));
    }




    /* =========================
       UPDATE
    ========================== */
    public function update(Request $request, $id)
{
    $request->validate([
        'meeting_datetime' => 'required|date',
        'project_id'       => 'required|exists:projects,id',
        'topic'            => 'required|string|max:255',
        'attachment'       => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,xlsx|max:2048',
    ]);

    $mom = MinutesOfMeeting::findOrFail($id);

    DB::transaction(function () use ($request, $mom) {
        $datetime = $request->meeting_datetime;
        $meetingDate = date('Y-m-d', strtotime($datetime));
        $meetingTime = date('H:i:s', strtotime($datetime));

        $participants = trim(strip_tags(str_replace('</li>', ', ', $request->participants)), ', ');
        $discussion   = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], $request->discussion_result)));

        $attachmentFilename = $mom->attachments;
        if ($request->hasFile('attachment')) {

            $file = $request->file('attachment');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('minutes-of-meeting', $filename, 'public');
            
            $attachmentFilename = json_encode([$filename]);
        }

        $mom->update([
            'project_id'        => $request->project_id,
            'meeting_date'      => $meetingDate,
            'meeting_time'      => $meetingTime,
            'location'          => $request->location,
            'topic'             => $request->topic,
            'participants'      => $participants,
            'discussion_result' => $discussion,
            'developer_tasks'   => json_encode($request->developer_tasks ?? []),
            'client_tasks'      => json_encode($request->client_tasks ?? []),
            'attachments'       => $attachmentFilename,
            'note'              => strip_tags($request->attachments_note),
        ]);
    });

    return redirect()->route('minutes-of-meeting.index')->with('success', 'MoM berhasil diperbarui');
}

    /* =========================
       DELETE
    ========================== */
    public function destroy($id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $mom->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Minutes of Meeting berhasil dihapus'
        ]);
    }

    public function datatable()
    {
        return DataTables::of(MinutesOfMeeting::with('project'))
            ->addIndexColumn()
            ->addColumn('project_name', function ($row) {
                return $row->project ? $row->project->project_name : '-';
            })
            ->editColumn('status', function ($row) {
                return '<span class="badge badge-light-success">Active</span>';
            })
            ->addColumn('action', function ($row) {
                return '
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-icon btn-sm btn-light-info btn-show"
                            data-id="' . $row->id . '">
                            <i class="ki-solid ki-eye fs-5"></i>
                        </button>
                        <button 
                            class="btn btn-icon btn-sm btn-danger btn-delete"
                            data-id="'.$row->id.'"
                            data-bs-toggle="tooltip"
                            title="Hapus">
                            <i class="ki-solid ki-trash fs-5"></i>
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['action'])


            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    public function generatePdf($id)
    {
        $mom = MinutesOfMeeting::with('project')->findOrFail($id);

        $pdf = Pdf::loadView(
            'pages.minutes-of-meeting.pdf.minutes-of-meeting',
            compact('mom')
            )->setPaper('A4', 'portrait');
        return $pdf->download('Surat_Konfirmasi_MoM_'.$mom->id.'.pdf');
    }

}
