<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\MinutesOfMeeting;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ManagerReportController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main' => 'Manager Report',
            'sub'  => 'Index'
        ];

        $developerTaskTotal = 0;
        $clientTaskTotal = 0;

        $moms = MinutesOfMeeting::select('developer_tasks', 'client_tasks')->get();

        foreach ($moms as $mom) {
            
            $devTasks = json_decode($mom->developer_tasks, true);
            if (is_array($devTasks)) {
                $developerTaskTotal += count($devTasks);
            }
            
            $clientTasks = json_decode($mom->client_tasks, true);
            if (is_array($clientTasks)) {
                $clientTaskTotal += count($clientTasks);
            }
        }

        $totalTask = $developerTaskTotal + $clientTaskTotal;

        $stats = [  
            'total'      => Project::count(),
            'planning'   => Project::where('status', 'planning')->count(),
            'running'    => Project::where('status', 'running')->count(),
            'completed'  => Project::where('status', 'completed')->count(),
            'cancelled'  => Project::where('status', 'cancelled')->count(),
            'total_mom'  => MinutesOfMeeting::whereMonth('meeting_date', now()->month)->count(),
            'developer'  => $developerTaskTotal,
            'client'     => $clientTaskTotal,
            'total_task' => $totalTask
        ];

        return view('pages.manager-report.index', compact('stats', 'breadcrumb'));
    }

    /* =========================
    DATATABLE - PROJECT PROGRESS
    ========================== */
    public function projectDatatable()
    {
        $query = Project::select([
            'id',
            'project_name',
            'progress',
            'status',
            'end_date',
            'client'
        ]);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('progress', function ($row) {
                return $row->progress ?? 0;
            })
            ->editColumn('status', function ($row) {
                return $row->status ?? 'planning';
            })
            ->editColumn('end_date', function ($row) {
                return $row->end_date ?? null;
            })
            ->editColumn('client', function ($row) {
                return $row->client ?? '-';
            })
            ->make(true);
    }

    /* =========================
    DATATABLE - MOM TABLE (TEAM PERFORMANCE)
    ========================== */
    public function momDatatable()
    {
        // Gunakan Query Builder dengan JOIN untuk menghindari error
        $query = DB::table('minutes_of_meetings')
            ->leftJoin('projects', 'minutes_of_meetings.project_id', '=', 'projects.id')
            ->select(
                'minutes_of_meetings.id',
                'projects.project_name',
                'minutes_of_meetings.topic',
                'minutes_of_meetings.meeting_date as date',
                'minutes_of_meetings.meeting_time as time',
                'minutes_of_meetings.location'
            )
            ->orderBy('minutes_of_meetings.meeting_date', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('project_name', function ($row) {
                return $row->project_name ?? '-';
            })
            ->editColumn('topic', function ($row) {
                return $row->topic ?? '-';
            })
            ->editColumn('date', function ($row) {
                return $row->date ? date('d M Y', strtotime($row->date)) : '-';
            })
            ->editColumn('time', function ($row) {
                return $row->time ? date('H:i', strtotime($row->time)) : '-';
            })
            ->editColumn('location', function ($row) {
                return $row->location ?? '-';
            })
            ->make(true);
    }
}