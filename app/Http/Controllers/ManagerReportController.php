<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\MinutesOfMeeting;

class ManagerReportController extends Controller
{
    public function index()
{
    $breadcrumb = [
        'main'  => 'Manager Report',
        'sub'   => 'Index'
    ];
    $stats = [
        'total_mom' => MinutesOfMeeting::count(),
        'total'     => Project::count(),
        'planning'  => Project::where('status', 'planning')->count(),
        'running'   => Project::where('status', 'running')->count(),
        'completed' => Project::where('status', 'completed')->count(),
        'cancelled' => Project::where('status', 'cancelled')->count(),
        'client' => MinutesOfMeeting::where('client_tasks')->count(),
        'developer' => MinutesOfMeeting::where('developer_tasks')->count(),
    ];
    return view('pages.manager-report.index', compact('breadcrumb', 'stats'));
}
}
