<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $taskQuery = $this->scopedTaskQuery($user);

        $totalProjects = (clone $projectQuery)->count();

        $projectStatuses = (clone $projectQuery)
            ->with(['client', 'minutesOfMeetings' => function ($q) {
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

        // Target Proyek tasks (incomplete first, completed at bottom like phone agenda/to-do widget)
        $targetTasks = (clone $taskQuery)
            ->with(['project', 'user'])
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END ASC")
            ->orderBy('deadline', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        // Client overview data (for Admin & Manager)
        $totalClients = Client::count();
        $activeClients = Client::where('status', 'active')->count();
        $recentClients = Client::orderByDesc('created_at')->limit(4)->get();

        // Role-specific extras
        $totalUsers = User::count();
        $roleCounts = [
            'admin'   => User::where('role', 'admin')->count(),
            'manager' => User::where('role', 'manager')->count(),
            'staff'   => User::where('role', 'staff')->count(),
        ];

        $teamMembers = collect();
        if ($user->role === 'manager') {
            $teamMembers = User::where('manager_id', $user->id)
                ->withCount([
                    'assignedTasks as total_tasks',
                    'assignedTasks as completed_tasks' => fn ($q) => $q->where('status', 'completed'),
                    'assignedTasks as pending_tasks' => fn ($q) => $q->where('status', '!=', 'completed'),
                ])
                ->orderBy('name')
                ->get();
        }

        // Role performance dataset for Progres Mingguan modal
        $rolePerformanceStats = $this->buildRolePerformanceStats($weekStart, $weekEnd);

        return view('pages.dashboard.index', compact(
            'user',
            'totalProjects',
            'totalMom',
            'pendingTasks',
            'overdueTasks',
            'monthlyMom',
            'monthlyMomCount',
            'projectStatuses',
            'breadcrumb',
            'weeklyData',
            'targetTasks',
            'totalClients',
            'activeClients',
            'recentClients',
            'totalUsers',
            'roleCounts',
            'teamMembers',
            'rolePerformanceStats'
        ));
    }

    public function toggleTargetTask(Request $request, $id)
    {
        $currentUser = Auth::user();
        $task = ProjectTask::with('project')->findOrFail($id);

        $allowed = $currentUser->role === 'admin'
            || ($currentUser->role === 'manager' && (
                $task->project?->created_by === $currentUser->id
                || $task->user_id === $currentUser->id
                || User::where('id', $task->user_id)->where('manager_id', $currentUser->id)->exists()
            ))
            || ($task->user_id === $currentUser->id);

        if (!$allowed) {
            return response()->json([
                'status'  => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah target tugas ini.',
            ], 403);
        }

        $completed = $request->boolean('completed');

        if ($completed) {
            $prevStatus = in_array($task->status, ['planning', 'running'], true)
                ? $task->status
                : (in_array($task->previous_status, ['planning', 'running'], true) ? $task->previous_status : 'running');
            $newStatus = 'completed';
            $task->update([
                'status'          => 'completed',
                'previous_status' => $prevStatus,
                'updated_by'      => $currentUser->id,
            ]);
        } else {
            $restoredStatus = in_array($task->previous_status, ['planning', 'running'], true)
                ? $task->previous_status
                : 'running';
            $newStatus = $restoredStatus;
            $task->update([
                'status'          => $restoredStatus,
                'previous_status' => null,
                'updated_by'      => $currentUser->id,
            ]);
        }

        // Recalculate parent project progress
        $projectId = $task->project_id;
        $totalTasks = ProjectTask::where('project_id', $projectId)->count();
        $completedTasks = ProjectTask::where('project_id', $projectId)->where('status', 'completed')->count();
        $progress = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        Project::where('id', $projectId)->update([
            'progress'   => $progress,
            'updated_by' => $currentUser->id,
        ]);

        NotificationService::notifyTaskStatusChanged($task, $currentUser->id);

        $kanbanColumn = match ($newStatus) {
            'completed' => 'Selesai (Done)',
            'planning'  => 'Perencanaan',
            default     => 'Berjalan',
        };

        return response()->json([
            'status'           => true,
            'task_id'          => $task->id,
            'task_status'      => $newStatus,
            'previous_status'  => $task->previous_status,
            'kanban_column'    => $kanbanColumn,
            'project_id'       => $projectId,
            'project_progress' => $progress,
            'message'          => $completed
                ? 'Target proyek ditandai selesai.'
                : 'Target proyek dibuka kembali.',
        ]);
    }

    private function buildRolePerformanceStats(Carbon $weekStart, Carbon $weekEnd): array
    {
        $users = User::query()
            ->withCount([
                'createdProjects as projects_count',
                'assignedTasks as total_tasks',
                'assignedTasks as completed_tasks' => fn ($q) => $q->where('status', 'completed'),
                'assignedTasks as weekly_completed_tasks' => fn ($q) => $q->where('status', 'completed')->whereBetween('updated_at', [$weekStart, $weekEnd]),
            ])
            ->orderByRaw("CASE WHEN role = 'admin' THEN 1 WHEN role = 'manager' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $momsByCreator = MinutesOfMeeting::selectRaw('created_by, count(*) as total')
            ->groupBy('created_by')
            ->pluck('total', 'created_by');

        return $users->map(function ($u) use ($momsByCreator) {
            $totalTasks = (int) $u->total_tasks;
            $completedTasks = (int) $u->completed_tasks;
            $rate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

            return [
                'id'               => $u->id,
                'name'             => $u->name,
                'email'            => $u->email,
                'role'             => $u->role,
                'projects_count'   => (int) $u->projects_count,
                'moms_count'       => (int) ($momsByCreator[$u->id] ?? 0),
                'total_tasks'      => $totalTasks,
                'completed_tasks'  => $completedTasks,
                'weekly_completed' => (int) $u->weekly_completed_tasks,
                'completion_rate'  => $rate,
            ];
        })->values()->all();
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

    private function scopedTaskQuery($user): Builder
    {
        $query = ProjectTask::query();

        if ($user->role === 'staff') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'manager') {
            $teamIds = User::where('manager_id', $user->id)->pluck('id')->push($user->id);
            $query->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('user_id', $teamIds)
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id));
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
