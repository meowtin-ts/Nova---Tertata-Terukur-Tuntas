<?php

namespace App\Http\Controllers;

use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $breadcrumb = [
            'main' => 'Dashboard',
            'sub'  => 'Index',
        ];

        $projectQuery = $this->scopedProjectQuery($user);
        $momQuery = $this->scopedMomQuery($user);

        $totalProjects = (clone $projectQuery)->count();

        $projectStatuses = (clone $projectQuery)
            ->with(['minutesOfMeetings' => function ($q) {
                $q->select('id', 'project_id', 'meeting_date')->latest('meeting_date')->limit(1);
            }])
            ->withMax('minutesOfMeetings', 'meeting_date')
            ->orderByRaw("CASE WHEN status = 'running' THEN 1 WHEN status = 'planning' THEN 2 WHEN status = 'completed' THEN 3 ELSE 4 END")
            ->orderByDesc('updated_at')
            ->orderBy('project_name')
            ->get();

        $monthlyMom = (clone $momQuery)
            ->with('project')
            ->whereYear('meeting_date', Carbon::now()->year)
            ->whereMonth('meeting_date', Carbon::now()->month)
            ->orderBy('meeting_date', 'desc')
            ->orderBy('meeting_time', 'desc')
            ->limit(5)
            ->get();

        $monthlyMomCount = (clone $momQuery)
            ->whereYear('meeting_date', Carbon::now()->year)
            ->whereMonth('meeting_date', Carbon::now()->month)
            ->count();

        $totalMom = (clone $momQuery)->count();

        $allScopedMoms = (clone $momQuery)->select('id', 'client_tasks', 'developer_tasks', 'meeting_date')->get();
        $pendingTasks = $this->calculatePendingTasks($allScopedMoms);
        $overdueTasks = $this->calculateOverdueTasks($allScopedMoms);

        // Weekly chart data (Monday .. Sunday of current week)
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();

        $projectsInWeek = (clone $projectQuery)
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->get(['id', 'created_at']);

        $projectsByDate = [];
        foreach ($projectsInWeek as $proj) {
            if ($proj->created_at) {
                $d = Carbon::parse($proj->created_at)->format('Y-m-d');
                $projectsByDate[$d] = ($projectsByDate[$d] ?? 0) + 1;
            }
        }

        $momsInWeek = (clone $momQuery)
            ->whereBetween('meeting_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get(['id', 'meeting_date']);

        $momsByDate = [];
        foreach ($momsInWeek as $mom) {
            if ($mom->meeting_date) {
                $d = Carbon::parse($mom->meeting_date)->format('Y-m-d');
                $momsByDate[$d] = ($momsByDate[$d] ?? 0) + 1;
            }
        }

        $weeklyData = [];
        for ($i = 0; $i < 7; $i++) {
            $dayCarbon = $weekStart->copy()->addDays($i);
            $date = $dayCarbon->format('Y-m-d');
            $weeklyData[] = [
                'date'     => $date,
                'label'    => $dayCarbon->translatedFormat('D, d M'),
                'projects' => $projectsByDate[$date] ?? 0,
                'moms'     => $momsByDate[$date] ?? 0,
            ];
        }

        return view('pages.dashboard.index', compact(
            'totalProjects',
            'totalMom',
            'pendingTasks',
            'overdueTasks',
            'monthlyMom',
            'monthlyMomCount',
            'projectStatuses',
            'breadcrumb',
            'weeklyData'
        ));
    }

    private function scopedProjectQuery($user): Builder
    {
        $query = Project::query();

        if ($user->role === 'staff') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('project_task', fn ($tq) => $tq->where('user_id', $user->id));
                if ($user->manager_id) {
                    $q->orWhere('created_by', $user->manager_id);
                }
            });
        } elseif ($user->role === 'manager') {
            $teamIds = User::where('manager_id', $user->id)->pluck('id')->push($user->id);
            $query->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', fn ($tq) => $tq->whereIn('user_id', $teamIds));
            });
        }

        return $query;
    }

    private function scopedMomQuery($user): Builder
    {
        $query = MinutesOfMeeting::query();

        if ($user->role === 'staff') {
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project.project_task', fn ($tq) => $tq->where('user_id', $user->id));
            });
        } elseif ($user->role === 'manager') {
            $teamIds = User::where('manager_id', $user->id)->pluck('id')->push($user->id);
            $query->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('created_by', $teamIds)
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id))
                    ->orWhereHas('project.project_task', fn ($tq) => $tq->whereIn('user_id', $teamIds));
            });
        }

        return $query;
    }

    private function normalizeTasks($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    private function calculatePendingTasks($moms): int
    {
        $pendingCount = 0;

        foreach ($moms as $mom) {
            foreach ([$this->normalizeTasks($mom->client_tasks), $this->normalizeTasks($mom->developer_tasks)] as $tasks) {
                foreach ($tasks as $task) {
                    if (is_array($task) && !empty($task['task']) && (($task['status'] ?? 'pending') === 'pending')) {
                        $pendingCount++;
                    }
                }
            }
        }

        return $pendingCount;
    }

    private function calculateOverdueTasks($moms): int
    {
        $overdueCount = 0;
        $today = Carbon::today();

        foreach ($moms as $mom) {
            foreach ([$this->normalizeTasks($mom->client_tasks), $this->normalizeTasks($mom->developer_tasks)] as $tasks) {
                foreach ($tasks as $task) {
                    if (is_array($task) && !empty($task['deadline']) && (($task['status'] ?? 'pending') !== 'done')) {
                        try {
                            if (Carbon::parse($task['deadline'])->lt($today)) {
                                $overdueCount++;
                            }
                        } catch (\Throwable $e) {
                            // Ignore malformed dates
                        }
                    }
                }
            }
        }

        return $overdueCount;
    }
}
