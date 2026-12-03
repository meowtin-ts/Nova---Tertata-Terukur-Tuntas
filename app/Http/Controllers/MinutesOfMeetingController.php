<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Support\MediaStorage;
use App\Services\NotificationService;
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

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('participants', $like, "%{$search}%")
                    ->orWhere('discussion_result', $like, "%{$search}%")
                    ->orWhereHas('project', fn($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request, 'sort', 'asc');

        $items = $query
            ->orderBy('meeting_date', $sortDir)
            ->orderBy('meeting_time', $sortDir)
            ->orderBy('id', $sortDir)
            ->get()
            ->groupBy(function ($mom) {
                return \Carbon\Carbon::parse($mom->meeting_date ?? $mom->created_at)->format('Y-m');
            });

        if ($request->ajax() || $request->boolean('partial')) {
            return view('pages.minutes-of-meeting.partials.timeline', compact('items'));
        }

        $projects = Project::orderBy('project_name')->get();

        return view('pages.minutes-of-meeting.index', compact(
            'breadcrumb',
            'items',
            'projects',
            'sortDir'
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
                if (MediaStorage::storeUploaded($file, 'minutes-of-meeting', $filename)) {
                    $attachmentFiles[] = $filename;
                }
            }
        }

        $mom = MinutesOfMeeting::create([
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

        NotificationService::notifyMomCreated($mom, auth()->id());
    });

    return redirect()
        ->route('minutes-of-meeting.index')
        ->with('success', 'Minutes of Meeting berhasil disimpan');
}

    /* =========================
       SHOW (VIEW DETAIL)
    ========================== */
    public function show(Request $request, $id)
    {
        $mom = MinutesOfMeeting::with('project.client')->findOrFail($id);

        $rawParticipants = $mom->participants ?? $mom->getRawOriginal('participants');
        $meetingDateIso = $mom->meeting_date
            ? \Carbon\Carbon::parse($mom->meeting_date)->format('Y-m-d')
            : null;

        $momData = [
            'id'                => $mom->id,
            'project_name'      => $mom->project->project_name ?? '-',
            'client_name'       => $mom->project->client->client_name ?? '-',
            'meeting_date'      => $meetingDateIso,
            'meeting_date_iso'  => $meetingDateIso,
            'meeting_time'      => $mom->meeting_time,
            'location'          => $mom->location,
            'topic'             => $mom->topic,
            'participants'      => $rawParticipants,
            'discussion_result' => $mom->discussion_result,
            'client_tasks'      => $mom->client_tasks,
            'developer_tasks'   => $mom->developer_tasks,
            'note'              => $mom->note,
            'attachments'       => $mom->attachments,
            'file_base_url'     => url('/minutes-of-meeting/file'),
            'edit_url'          => route('minutes-of-meeting.edit', $mom->id),
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data'   => $momData,
            ]);
        }

        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Detail Minutes of Meeting',
        ];

        return view('pages.minutes-of-meeting.show', compact('mom', 'momData', 'breadcrumb'));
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
            if (MediaStorage::storeUploaded($file, 'minutes-of-meeting', $filename)) {
                $attachmentFilename = json_encode([$filename]);
            }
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

    public function datatable(Request $request)
    {
        $query = MinutesOfMeeting::with('project');

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('participants', $like, "%{$search}%")
                    ->orWhere('discussion_result', $like, "%{$search}%")
                    ->orWhereHas('project', fn($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('client_id')) {
            $query->whereHas('project', fn($pq) => $pq->where('client_id', $request->input('client_id')));
        }

        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('meeting_date', $sortDir)
                  ->orderBy('meeting_time', $sortDir)
                  ->orderBy('id', $sortDir);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('project_name', function ($row) {
                return $row->project ? $row->project->project_name : '-';
            })
            ->editColumn('status', function ($row) {
                return '<span class="badge badge-light-success">Active</span>';
            })
            ->addColumn('action', function ($row) {
                $user = auth()->user();
                $canManage = $user && (
                    in_array($user->role, ['admin', 'manager'], true)
                    || ($row->created_by && (int) $row->created_by === (int) $user->id)
                );

                $buttons = [
                    [
                        'type' => 'read',
                        'tag' => 'a',
                        'href' => route('mom.pdf', $row->id),
                        'target' => '_blank',
                        'title' => 'Buka / Unduh PDF',
                        'i18n' => 'common.read_file',
                    ],
                    [
                        'type' => 'view',
                        'class' => 'btn-show btn-detail-mom',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ];

                if ($canManage) {
                    $buttons[] = [
                        'type' => 'edit',
                        'tag' => 'a',
                        'href' => route('minutes-of-meeting.edit', $row->id),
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
