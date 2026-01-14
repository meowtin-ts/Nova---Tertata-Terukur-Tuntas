<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MinutesOfMeetingController extends Controller
{
    /* =========================
       INDEX
    ========================== */
    public function index()
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Minutes of Meeting'
        ];

        $item = MinutesOfMeeting::with('project')->latest()->get();
        $projects = Project::orderBy('project_name')->get();

        return view('pages.minutes-of-meeting.index', compact('breadcrumb', 'item', 'projects'));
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

            // Handle file attachments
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
                'participants'      => $request->participants,
                'discussion_result' => $request->discussion_result,
                'developer_tasks'   => json_encode($request->developer_tasks ?? []),
                'client_tasks'      => json_encode($request->client_tasks ?? []),
                'attachments'       => json_encode($attachmentFiles),
                'note'              => $request->attachments_note,
                'created_by'        => auth()->id(),
            ]);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Minutes of Meeting berhasil disimpan'
        ]);
    }


    /* =========================
       SHOW (VIEW DETAIL)
    ========================== */
    public function show(Request $request, $id)
    {
        $mom = MinutesOfMeeting::with('project')->findOrFail($id);

        if ($request->ajax()) {
            return response()->json([
                'data' => [
                    'id'            => $mom->id,
                    'project_name'  => $mom->project?->project_name ?? '-',
                    'meeting_date'  => $mom->meeting_date,
                    'meeting_time'  => $mom->meeting_time,
                    'location'      => $mom->location ?? '-',
                    'topic'         => $mom->topic ?? '-',
                    'participants'  => $mom->participants ?? '-',
                    'discussion_result' => $mom->discussion_result ?? '-',
                    'developer_tasks'   => $mom->developer_tasks ?? '-',
                    'client_tasks'      => $mom->client_tasks ?? '-',
                    'attachments'       => json_decode($mom->attachments, true) ?? [],
                    'note'              => $mom->note ?? '-',
                ]
            ]);
        }

        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Minutes of Meeting Detail'
        ];

         $projects = Project::orderBy('project_name')->get();

        return view('pages.minutes-of-meeting.show', compact('mom', 'breadcrumb', 'projects'));
    }

    /* =========================
       EDIT
    ========================== */
    public function edit($id)
    {
        $MoM = MinutesOfMeeting::findOrFail($id);
    
        return response()->json([
            'status' => true,
            'data' => $MoM
        ]);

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
        ]);

        $mom = MinutesOfMeeting::findOrFail($id);

        $datetime = $request->meeting_datetime;
        $meetingDate = date('Y-m-d', strtotime($datetime));
        $meetingTime = date('H:i:s', strtotime($datetime));

        $mom->update([
            'project_id'   => $request->project_id,
            'meeting_date' => $meetingDate,
            'meeting_time' => $meetingTime,
            'location'     => $request->location,
            'topic'        => $request->topic,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Minutes of Meeting berhasil diperbarui'
        ]);
    }

    /* =========================
       DELETE
    ========================== */
    public function destroy($id)
    {
        MinutesOfMeeting::findOrFail($id)->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Minutes of Meeting berhasil dihapus'
        ]);
    }

    public function datatable()
    {
        return DataTables::of(MinutesOfMeeting::with('project')->latest())
            ->addIndexColumn()

            ->addColumn('project_name', function ($row) {
                return $row->project ? $row->project->project_name : '-';
            })

            ->editColumn('meeting_date', function ($row) {
                return $row->meeting_date
                    ? \Carbon\Carbon::parse($row->meeting_date)->format('d M Y')
                    : '-';
            })

            ->editColumn('meeting_time', function ($row) {
                return $row->meeting_time ?? '-';
            })

            ->editColumn('location', function ($row) {
                return $row->location ?? '-';
            })

            ->editColumn('topic', function ($row) {
                return $row->topic ?? '-';
            })

            ->addColumn('action', function ($row) {
                $showUrl = route('minutes-of-meeting.show', $row->id);
                $editUrl = route('minutes-of-meeting.edit', $row->id);

                return '
                 <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-icon btn-sm btn-light-info btn-show"
                            data-id="' . $row->id . '">
                            <i class="ki-solid ki-eye fs-5"></i>
                        </button>
                        <button 
                            class="btn btn-icon btn-sm btn-primary btn-edit"
                            data-id="' . $row->id . '"
                            data-bs-toggle="tooltip"
                            title="Edit">
                            <i class="ki-solid ki-pencil fs-5"></i>
                        </button>

                        <button 
                            class="btn btn-icon btn-sm btn-danger btn-delete"
                            data-id="' . $row->id . '"
                            data-bs-toggle="tooltip"
                            title="Hapus">
                            <i class="ki-solid ki-trash fs-5"></i>
                        </button>
                    </div>
                 ';
            })

            ->rawColumns(['action'])
            ->make(true);
    }
}
