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

            $projectStatuses = Project::withMax('minutesOfMeetings', 'meeting_date')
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

        // Weekly chart data (last 7 days)
        $weekStart = Carbon::now()->startOfWeek();
        $weeklyData = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);
            $projectCount = Project::whereDate('created_at', $date)->count();
            $momCount = MinutesOfMeeting::whereDate('meeting_date', $date)->count();
            $weeklyData[] = [
                'date' => $date->format('Y-m-d'),
                'projects' => $projectCount,
                'moms' => $momCount,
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
            // Client tasks
            if ($mom->client_tasks) {
                $clientTasks = json_decode($mom->client_tasks, true);
                if (is_array($clientTasks)) {
                    foreach ($clientTasks as $task) {
                        if (isset($task['status']) && $task['status'] === 'pending') {
                            $pendingCount++;
                        }
                    }
                }
            }

            // Developer tasks
            if ($mom->developer_tasks) {
                $developerTasks = json_decode($mom->developer_tasks, true);
                if (is_array($developerTasks)) {
                    foreach ($developerTasks as $task) {
                        if (isset($task['status']) && $task['status'] === 'pending') {
                            $pendingCount++;
                        }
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
            // Client tasks
            if ($mom->client_tasks) {
                $clientTasks = json_decode($mom->client_tasks, true);
                if (is_array($clientTasks)) {
                    foreach ($clientTasks as $task) {
                        if (isset($task['deadline']) && isset($task['status'])) {
                            $deadline = Carbon::parse($task['deadline']);
                            if ($deadline->lt($today) && $task['status'] !== 'done') {
                                $overdueCount++;
                            }
                        }
                    }
                }
            }

            // Developer tasks
            if ($mom->developer_tasks) {
                $developerTasks = json_decode($mom->developer_tasks, true);
                if (is_array($developerTasks)) {
                    foreach ($developerTasks as $task) {
                        if (isset($task['deadline']) && isset($task['status'])) {
                            $deadline = Carbon::parse($task['deadline']);
                            if ($deadline->lt($today) && $task['status'] !== 'done') {
                                $overdueCount++;
                            }
                        }
                    }
                }
            }
        }

        return $overdueCount;
    }
}