<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\MinutesOfMeeting;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $breadcrumb = [
            'main'  => 'Dashboard',
            'sub'   => 'Index'
        ];

        // Role-based filtering
        if ($user->role === 'staff') {
            // Staff: hanya project yang dia terlibat
            $totalProjects = Project::whereHas('project_task', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->count();

            $projectStatuses = Project::whereHas('project_task', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })->withMax('minutesOfMeetings', 'meeting_date')
                ->orderByRaw("CASE WHEN status IN ('Active', 'On Going') THEN 1 WHEN status = 'Finished' THEN 2 ELSE 3 END")
                ->orderBy('project_name')
                ->get();

            $monthlyMom = MinutesOfMeeting::with('project')
                ->whereHas('project.project_task', function($q) use ($user) {
                    $q->where('user_id', $user->id);
                })
                ->whereYear('meeting_date', Carbon::now()->year)
                ->whereMonth('meeting_date', Carbon::now()->month)
                ->orderBy('meeting_date', 'desc')
                ->orderBy('meeting_time', 'desc')
                ->limit(5)
                ->get();

        } elseif ($user->role === 'manager') {
            // Manager: project timnya
            $teamIds = \App\Models\User::where('manager_id', $user->id)->pluck('id')->push($user->id);

            $totalProjects = Project::whereHas('project_task', function($q) use ($teamIds) {
                $q->whereIn('user_id', $teamIds);
            })->count();

            $projectStatuses = Project::whereHas('project_task', function($q) use ($teamIds) {
                $q->whereIn('user_id', $teamIds);
            })->withMax('minutesOfMeetings', 'meeting_date')
                ->orderByRaw("CASE WHEN status IN ('Active', 'On Going') THEN 1 WHEN status = 'Finished' THEN 2 ELSE 3 END")
                ->orderBy('project_name')
                ->get();

            $monthlyMom = MinutesOfMeeting::with('project')
                ->whereHas('project.project_task', function($q) use ($teamIds) {
                    $q->whereIn('user_id', $teamIds);
                })
                ->whereYear('meeting_date', Carbon::now()->year)
                ->whereMonth('meeting_date', Carbon::now()->month)
                ->orderBy('meeting_date', 'desc')
                ->orderBy('meeting_time', 'desc')
                ->limit(5)
                ->get();

        } else {
            // Admin: semua
            $totalProjects = Project::count();

            $projectStatuses = Project::with(['minutesOfMeetings' => function($q) {
                    $q->select('project_id', 'meeting_date')->latest('meeting_date')->limit(1);
                }])
                ->withMax('minutesOfMeetings', 'meeting_date')
                ->orderByRaw("CASE WHEN status IN ('Active', 'On Going') THEN 1 WHEN status = 'Finished' THEN 2 ELSE 3 END")
                ->orderBy('project_name')
                ->get();

            $monthlyMom = MinutesOfMeeting::with('project')
                ->whereYear('meeting_date', Carbon::now()->year)
                ->whereMonth('meeting_date', Carbon::now()->month)
                ->orderBy('meeting_date', 'desc')
                ->orderBy('meeting_time', 'desc')
                ->limit(5)
                ->get();
        }
                
        $totalMom = MinutesOfMeeting::count();
        $pendingTasks = $this->calculatePendingTasks();
        $overdueTasks = $this->calculateOverdueTasks();

        // Weekly chart data (last 7 days) - optimized
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6);

        $projectsByDate = Project::whereBetween('created_at', [$weekStart, $weekEnd])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        $momsByDate = MinutesOfMeeting::whereBetween('meeting_date', [$weekStart, $weekEnd])
            ->selectRaw('meeting_date as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        $weeklyData = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i)->format('Y-m-d');
            $weeklyData[] = [
                'date' => $date,
                'projects' => $projectsByDate[$date] ?? 0,
                'moms' => $momsByDate[$date] ?? 0,
            ];
        }

        return view('pages.dashboard.index', compact(
            'totalProjects',
            'totalMom',
            'pendingTasks',
            'overdueTasks',
            'monthlyMom',
            'projectStatuses',
            'breadcrumb',
            'weeklyData'
        ));
    }

    /**
     * Hitung total task pending (client + developer)
     */
    private function calculatePendingTasks()
    {
        $moms = MinutesOfMeeting::all();
        $pendingCount = 0;

        foreach ($moms as $mom) {
            // Client tasks (already cast to array)
            if ($mom->client_tasks && is_array($mom->client_tasks)) {
                foreach ($mom->client_tasks as $task) {
                    if (isset($task['status']) && $task['status'] === 'pending') {
                        $pendingCount++;
                    }
                }
            }

            // Developer tasks (already cast to array)
            if ($mom->developer_tasks && is_array($mom->developer_tasks)) {
                foreach ($mom->developer_tasks as $task) {
                    if (isset($task['status']) && $task['status'] === 'pending') {
                        $pendingCount++;
                    }
                }
            }
        }

        return $pendingCount;
    }

    private function calculateOverdueTasks()
    {
        $moms = MinutesOfMeeting::all();
        $overdueCount = 0;
        $today = Carbon::today();

        foreach ($moms as $mom) {
            // Client tasks (already cast to array)
            if ($mom->client_tasks && is_array($mom->client_tasks)) {
                foreach ($mom->client_tasks as $task) {
                    if (isset($task['deadline']) && isset($task['status'])) {
                        $deadline = Carbon::parse($task['deadline']);
                        if ($deadline->lt($today) && $task['status'] !== 'done') {
                            $overdueCount++;
                        }
                    }
                }
            }

            // Developer tasks (already cast to array)
            if ($mom->developer_tasks && is_array($mom->developer_tasks)) {
                foreach ($mom->developer_tasks as $task) {
                    if (isset($task['deadline']) && isset($task['status'])) {
                        $deadline = Carbon::parse($task['deadline']);
                        if ($deadline->lt($today) && $task['status'] !== 'done') {
                            $overdueCount++;
                        }
                    }
                }
            }
        }

        return $overdueCount;
    }
}