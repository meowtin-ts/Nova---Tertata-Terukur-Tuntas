<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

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

        return view('pages.minutes-of-meeting.index', compact('breadcrumb', 'item'));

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

        return view('minutes-of-meeting.index', compact('breadcrumb', 'projects'));
    }


    /* =========================
       SHOW (VIEW DETAIL)
    ========================== */
    public function show($id)
    {
        $mom = MinutesOfMeeting::with('project')->findOrFail($id);

        return view('minutes-of-meeting.show', compact('mom'));
    }

    /* =========================
       EDIT
    ========================== */
    public function edit($id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $projects = Project::orderBy('project_name')->get();

        return view('minutes-of-meeting.edit', compact('mom', 'projects'));
    }

    /* =========================
       UPDATE
    ========================== */
    public function update(Request $request, $id)
    {
        $request->validate([
            'meeting_date' => 'required|date',
            'topic'        => 'required|string|max:255',
        ]);

        $mom = MinutesOfMeeting::findOrFail($id);

        DB::transaction(function () use ($request, $mom) {
            $mom->update([
                'project_id'         => $request->project_id,
                'meeting_date'       => $request->meeting_date,
                'meeting_time'       => $request->meeting_time,
                'location'           => $request->location,
                'topic'              => $request->topic,
                'participants'       => $request->participants,
                'discussion_result'  => $request->discussion_result,
                'developer_tasks'    => $request->developer_tasks,
                'client_tasks'       => $request->client_tasks,
                'attachments'        => $request->attachments,
                'note'               => $request->note,
            ]);
        });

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
}
