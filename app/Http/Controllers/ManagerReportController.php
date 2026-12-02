<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Project;
use App\Models\MinutesOfMeeting;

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
        'total_task' =>$totalTask
    ];

    $clients = Client::orderBy('client_name')->get();
    $projects = Project::orderBy('project_name')->get();

    return view('pages.manager-report.index', compact('stats', 'breadcrumb', 'clients', 'projects'));
}
}
