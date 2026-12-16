<?php

namespace App\Services;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Prepares dashboard metrics, chart geometry, and target task updates.
 */
class DashboardService
{
    public function buildDashboardData(User $user): array
    {
        $teamIds = $user->role === 'manager' ? $user->teamMemberIdsWithSelf() : null;

        $projectStatuses = Project::query()
            ->visibleTo($user, $teamIds)
            ->with(['client', 'minutesOfMeetings' => function ($q) {
                $q->select('id', 'project_id', 'meeting_date')->latest('meeting_date')->limit(1);
            }])
            ->withMax('minutesOfMeetings', 'meeting_date')
            ->orderByRaw("CASE WHEN status = 'running' THEN 1 WHEN status = 'planning' THEN 2 WHEN status = 'completed' THEN 3 ELSE 4 END")
            ->orderByDesc('updated_at')
            ->orderBy('project_name')
            ->get();

        $totalProjects = $projectStatuses->count();
        $now = Carbon::now();

        $momQuery = MinutesOfMeeting::query()->visibleTo($user, $teamIds);
        $monthlyMom = (clone $momQuery)
            ->with('project')
            ->whereYear('meeting_date', $now->year)
            ->whereMonth('meeting_date', $now->month)
            ->orderBy('meeting_date', 'desc')
            ->orderBy('meeting_time', 'desc')
            ->limit(5)
            ->get();

        $allScopedMoms = (clone $momQuery)
            ->select('id', 'client_tasks', 'developer_tasks', 'meeting_date')
            ->get();

        $totalMom = $allScopedMoms->count();
        $monthlyMomCount = $allScopedMoms->filter(
            fn ($m) => $m->meeting_date && $m->meeting_date->year === $now->year && $m->meeting_date->month === $now->month
        )->count();

        $pendingTasks = $this->calculatePendingTasks($allScopedMoms);
        $overdueTasks = $this->calculateOverdueTasks($allScopedMoms);

        $weekStart = $now->copy()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
        $weeklyData = $this->buildWeeklyData($projectStatuses, $allScopedMoms, $weekStart, $weekEnd);

        $targetTasks = ProjectTask::query()
            ->visibleTo($user, $teamIds)
            ->with(['project', 'user'])
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END ASC")
            ->orderBy('deadline', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        $clientSummary = Client::selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count")->first();
        $totalClients = (int) ($clientSummary->total ?? 0);
        $activeClients = (int) ($clientSummary->active_count ?? 0);
        $recentClients = Client::orderByDesc('created_at')
            ->limit(4)
            ->get(['id', 'client_name', 'pic_name', 'client_type', 'status', 'created_at']);

        $teamMembers = $this->loadManagerTeamMembers($user);
        $rolePerformanceStats = $this->buildRolePerformanceStats($weekStart, $weekEnd);
        $totalUsers = count($rolePerformanceStats);
        $roleCounts = $this->countByRole($rolePerformanceStats);

        $roleKey = in_array($user->role ?? 'staff', ['admin', 'manager', 'staff'], true) ? $user->role : 'staff';
        $activeCount = $projectStatuses->where('status', 'running')->count();
        $finishedCount = $projectStatuses->where('status', 'completed')->count();
        $planningCount = $projectStatuses->where('status', 'planning')->count();
        $activePct = $totalProjects > 0 ? (int) round(($activeCount / $totalProjects) * 100) : 0;

        $weeklyChart = $this->buildWeeklyChartGeometry($weeklyData);

        $featuredProjects = $projectStatuses->take(3)->map(fn (Project $project) => $this->presentFeaturedProject($project));
        $recentMoms = $monthlyMom->take(2)->map(fn (MinutesOfMeeting $mom, int $idx) => $this->presentRecentMom($mom, $idx));

        $targetTaskView = $this->presentTargetTasks($targetTasks);
        $staffSummary = $this->presentStaffSummary($targetTasks);
        $monthCards = $this->presentMonthCards($roleKey, $monthlyMomCount, $activeCount, $finishedCount, $planningCount, $activePct, $staffSummary);

        return [
            'user' => $user,
            'roleKey' => $roleKey,
            'breadcrumb' => ['main' => 'Dashboard', 'sub' => 'Index'],
            'totalProjects' => $totalProjects,
            'totalMom' => $totalMom,
            'pendingTasks' => $pendingTasks,
            'overdueTasks' => $overdueTasks,
            'monthlyMom' => $monthlyMom,
            'monthlyMomCount' => $monthlyMomCount,
            'momCountDisplay' => $monthlyMomCount,
            'projectStatuses' => $projectStatuses,
            'featuredProjects' => $featuredProjects,
            'recentMoms' => $recentMoms,
            'weeklyData' => $weeklyData,
            'weeklyChart' => $weeklyChart,
            'activeCount' => $activeCount,
            'finishedCount' => $finishedCount,
            'planningCount' => $planningCount,
            'activePct' => $activePct,
            'targetTasks' => $targetTasks,
            'targetTaskView' => $targetTaskView,
            'staffSummary' => $staffSummary,
            'monthCard' => $monthCards,
            'totalClients' => $totalClients,
            'activeClients' => $activeClients,
            'recentClients' => $recentClients,
            'totalUsers' => $totalUsers,
            'roleCounts' => $roleCounts,
            'teamMembers' => $teamMembers,
            'rolePerformanceStats' => $rolePerformanceStats,
        ];
    }

    public function toggleTargetTask(User $actor, ProjectTask $task, bool $completed): array
    {
        if ($completed) {
            $prevStatus = in_array($task->status, ['planning', 'running'], true)
                ? $task->status
                : (in_array($task->previous_status, ['planning', 'running'], true) ? $task->previous_status : 'running');
            $newStatus = 'completed';
            $task->update([
                'status' => 'completed',
                'previous_status' => $prevStatus,
                'updated_by' => $actor->id,
            ]);
        } else {
            $restoredStatus = in_array($task->previous_status, ['planning', 'running'], true)
                ? $task->previous_status
                : 'running';
            $newStatus = $restoredStatus;
            $task->update([
                'status' => $restoredStatus,
                'previous_status' => null,
                'updated_by' => $actor->id,
            ]);
        }

        $projectId = $task->project_id;
        $totalTasks = ProjectTask::where('project_id', $projectId)->count();
        $completedTasks = ProjectTask::where('project_id', $projectId)->where('status', 'completed')->count();
        $progress = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $project = Project::find($projectId);
        $nextProjectStatus = $project?->status ?? 'planning';
        $projectUpdate = [
            'progress' => $progress,
            'updated_by' => $actor->id,
        ];

        if ($project && $totalTasks > 0) {
            if ($progress === 100 && $project->status !== 'cancelled') {
                $nextProjectStatus = 'completed';
                $projectUpdate['status'] = 'completed';
            } elseif ($progress < 100 && $project->status === 'completed') {
                $nextProjectStatus = 'running';
                $projectUpdate['status'] = 'running';
            }
        }

        if ($project) {
            $project->update($projectUpdate);
        }

        NotificationService::notifyTaskStatusChanged($task, $actor->id);

        $kanbanColumn = match ($newStatus) {
            'completed' => 'Selesai (Done)',
            'planning' => 'Perencanaan',
            default => 'Berjalan',
        };

        return [
            'status' => true,
            'task_id' => $task->id,
            'task_status' => $newStatus,
            'previous_status' => $task->previous_status,
            'kanban_column' => $kanbanColumn,
            'project_id' => $projectId,
            'project_progress' => $progress,
            'project_status' => $nextProjectStatus,
            'message' => $completed
                ? 'Target proyek ditandai selesai.'
                : 'Target proyek dibuka kembali.',
        ];
    }

    private function buildWeeklyData(Collection $projectStatuses, Collection $allScopedMoms, Carbon $weekStart, Carbon $weekEnd): array
    {
        $projectsByDate = [];
        foreach ($projectStatuses as $proj) {
            if ($proj->created_at && $proj->created_at->betweenIncluded($weekStart, $weekEnd)) {
                $d = $proj->created_at->format('Y-m-d');
                $projectsByDate[$d] = ($projectsByDate[$d] ?? 0) + 1;
            }
        }

        $weekStartDate = $weekStart->toDateString();
        $weekEndDate = $weekEnd->toDateString();
        $momsByDate = [];
        foreach ($allScopedMoms as $mom) {
            if ($mom->meeting_date) {
                $d = $mom->meeting_date->format('Y-m-d');
                if ($d >= $weekStartDate && $d <= $weekEndDate) {
                    $momsByDate[$d] = ($momsByDate[$d] ?? 0) + 1;
                }
            }
        }

        $weeklyData = [];
        for ($i = 0; $i < 7; $i++) {
            $dayCarbon = $weekStart->copy()->addDays($i);
            $date = $dayCarbon->format('Y-m-d');
            $weeklyData[] = [
                'date' => $date,
                'label' => $dayCarbon->translatedFormat('D, d M'),
                'projects' => $projectsByDate[$date] ?? 0,
                'moms' => $momsByDate[$date] ?? 0,
            ];
        }

        return $weeklyData;
    }

    private function buildWeeklyChartGeometry(array $weeklyData): array
    {
        $weekLabels = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
        $weeklyProjects = array_map(fn ($d) => (int) ($d['projects'] ?? 0), $weeklyData);
        $weeklyMoms = array_map(fn ($d) => (int) ($d['moms'] ?? 0), $weeklyData);
        $hasWeeklyActivity = (max($weeklyProjects) > 0) || (max($weeklyMoms) > 0);
        $maxVal = max(array_merge($weeklyProjects, $weeklyMoms)) ?: 1;

        $projectPoints = [];
        $momPoints = [];
        $baselineProjectY = [66, 86, 76, 68, 70, 50, 74];
        $baselineMomY = [74, 78, 74, 62, 68, 60, 72];

        foreach ($weeklyData as $i => $day) {
            $x = 12 + ($i * 49);
            if ($hasWeeklyActivity) {
                $yProject = 84 - (($day['projects'] / $maxVal) * 52);
                $yMom = 84 - (($day['moms'] / $maxVal) * 52);
            } else {
                $yProject = $baselineProjectY[$i] ?? 74;
                $yMom = $baselineMomY[$i] ?? 72;
            }
            $projectPoints[] = [
                'x' => $x,
                'y' => round($yProject, 1),
                'projects' => (int) ($day['projects'] ?? 0),
                'moms' => (int) ($day['moms'] ?? 0),
                'label' => $day['label'] ?? ($weekLabels[$i] ?? ''),
                'x_pct' => round(($x / 320) * 100, 1),
                'top_px' => max(2, (int) round(round($yProject, 1) - 34)),
            ];
            $momPoints[] = [
                'x' => $x,
                'y' => round($yMom, 1),
            ];
        }

        $projectPath = $this->buildSmoothPath($projectPoints);
        $momPath = $this->buildSmoothPath($momPoints);

        $peakIndex = 0;
        $lowestY = 999;
        foreach ($projectPoints as $idx => $pt) {
            if ($pt['y'] < $lowestY) {
                $lowestY = $pt['y'];
                $peakIndex = $idx;
            }
        }
        $peakPoint = $projectPoints[$peakIndex] ?? ['x' => 257, 'y' => 50];

        return [
            'weekLabels' => $weekLabels,
            'todayIso' => now()->dayOfWeekIso,
            'projectPoints' => $projectPoints,
            'projectPath' => $projectPath,
            'momPath' => $momPath,
            'peakPoint' => $peakPoint,
            'badgeLeftPct' => round(($peakPoint['x'] / 320) * 100, 1),
            'badgeTopPx' => max(2, (int) round($peakPoint['y'] - 34)),
        ];
    }

    private function buildSmoothPath(array $pts): string
    {
        $count = count($pts);
        if ($count === 0) {
            return '';
        }
        $path = 'M' . $pts[0]['x'] . ' ' . $pts[0]['y'];
        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $pts[max(0, $i - 1)];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[min($count - 1, $i + 2)];
            $cp1x = round($p1['x'] + ($p2['x'] - $p0['x']) / 6, 1);
            $cp1y = round($p1['y'] + ($p2['y'] - $p0['y']) / 6, 1);
            $cp2x = round($p2['x'] - ($p3['x'] - $p1['x']) / 6, 1);
            $cp2y = round($p2['y'] - ($p3['y'] - $p1['y']) / 6, 1);
            $path .= " C{$cp1x} {$cp1y}, {$cp2x} {$cp2y}, {$p2['x']} {$p2['y']}";
        }

        return $path;
    }

    private function presentFeaturedProject(Project $project): array
    {
        $isFinished = $project->status === 'completed';
        $ringPct = max(0, min(100, (int) ($project->progress ?? 0)));
        $ringCirc = 2 * 3.14159 * 14;
        $ringDash = $ringCirc * ($ringPct / 100);

        return [
            'id' => $project->id,
            'name' => $project->project_name,
            'status' => $project->status,
            'status_label' => ucfirst((string) $project->status),
            'dot_color' => $isFinished ? '#34d399' : ($project->status === 'running' ? '#60a5fa' : '#fbbf24'),
            'ring_pct' => $ringPct,
            'ring_dasharray' => number_format($ringDash, 2, '.', '') . ' ' . number_format($ringCirc, 2, '.', ''),
            'last_meeting_formatted' => $project->minutes_of_meetings_max_meeting_date
                ? format_localized_date($project->minutes_of_meetings_max_meeting_date)
                : null,
        ];
    }

    private function presentRecentMom(MinutesOfMeeting $mom, int $idx): array
    {
        return [
            'id' => $mom->id,
            'topic' => $mom->topic,
            'topic_short' => \Illuminate\Support\Str::limit($mom->topic, 46),
            'project_name' => $mom->project->project_name ?? '-',
            'meeting_date_formatted' => format_localized_date($mom->meeting_date),
            'meeting_time_formatted' => $mom->meeting_time ? Carbon::parse($mom->meeting_time)->format('H:i') : '-',
            'is_first' => $idx === 0,
        ];
    }

    private function presentTargetTasks(Collection $targetTasks): array
    {
        $items = $targetTasks->map(function (ProjectTask $task) {
            $isDone = $task->status === 'completed';
            $prevStatus = in_array($task->previous_status, ['planning', 'running'], true)
                ? $task->previous_status
                : ($isDone ? 'running' : $task->status);

            return [
                'id' => $task->id,
                'nama' => $task->nama,
                'status' => $task->status,
                'prev_status' => $prevStatus,
                'is_done' => $isDone,
                'project_id' => $task->project_id,
                'project_code' => $task->project?->project_code ?? '',
                'project_name' => $task->project?->project_name ?? '-',
                'project_progress' => max(0, min(100, (int) ($task->project?->progress ?? 0))),
                'project_status' => $task->project?->status ?? 'planning',
            ];
        })->values();

        return [
            'total' => $items->count(),
            'completed' => $items->where('is_done', true)->count(),
            'items' => $items,
        ];
    }

    private function presentStaffSummary(Collection $targetTasks): array
    {
        $total = $targetTasks->count();
        $completed = $targetTasks->where('status', 'completed')->count();
        $running = $targetTasks->where('status', 'running')->count();
        $planning = $targetTasks->where('status', 'planning')->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'running' => $running,
            'planning' => $planning,
            'pending' => $total - $completed,
            'pct' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'upcomingDeadlines' => $targetTasks->where('status', '!=', 'completed')->take(4)->values(),
        ];
    }

    private function presentMonthCards(
        string $roleKey,
        int $monthlyMomCount,
        int $activeCount,
        int $finishedCount,
        int $planningCount,
        int $activePct,
        array $staffSummary
    ): array {
        $circumference = 2 * 3.14159 * 38;
        $monthLabel = now()->format('F Y');

        if ($roleKey === 'staff') {
            $pct = $staffSummary['pct'];
            $strokeDash = $circumference * ($pct / 100);

            return [
                'title' => 'Penyelesaian Tugas Saya',
                'titleI18n' => null,
                'badgeLabel' => 'Personal',
                'badgeClass' => 'badge-light-primary',
                'subtitleStrong' => $staffSummary['completed'] . ' dari ' . $staffSummary['total'],
                'subtitleRest' => 'tugas selesai',
                'legendItems' => [
                    ['dotClass' => 'nova-legend-dot--finished', 'i18n' => 'dashboard.legend_finished', 'label' => 'Selesai', 'count' => $staffSummary['completed']],
                    ['dotClass' => 'nova-legend-dot--active', 'i18n' => 'dashboard.legend_running', 'label' => 'Berjalan', 'count' => $staffSummary['running']],
                    ['dotClass' => 'nova-legend-dot--pending', 'i18n' => 'dashboard.legend_planning', 'label' => 'Perencanaan', 'count' => $staffSummary['planning']],
                ],
                'pct' => $pct,
                'pctLabel' => 'selesai',
                'pctLabelI18n' => 'dashboard.done_label',
                'ringColor' => 'var(--nova-legend-finished)',
                'strokeDasharray' => number_format($strokeDash, 2, '.', '') . ' ' . number_format($circumference, 2, '.', ''),
            ];
        }

        $strokeDash = $circumference * ($activePct / 100);

        return [
            'title' => 'Progres Bulan Ini',
            'titleI18n' => 'dashboard.month_progress',
            'badgeLabel' => $roleKey === 'admin' ? 'Seluruh Sistem' : 'Tim & Proyek',
            'badgeClass' => $roleKey === 'admin' ? 'badge-light-warning' : 'badge-light-success',
            'subtitleStrong' => $monthlyMomCount . ' MoM',
            'subtitleRest' => 'pada ' . $monthLabel,
            'legendItems' => [
                ['dotClass' => 'nova-legend-dot--active', 'i18n' => 'dashboard.legend_active', 'label' => 'Aktif', 'count' => $activeCount],
                ['dotClass' => 'nova-legend-dot--finished', 'i18n' => 'dashboard.legend_finished', 'label' => 'Selesai', 'count' => $finishedCount],
                ['dotClass' => 'nova-legend-dot--pending', 'i18n' => 'dashboard.legend_pending', 'label' => 'Tertunda', 'count' => $planningCount],
            ],
            'pct' => $activePct,
            'pctLabel' => 'aktif',
            'pctLabelI18n' => 'dashboard.active_label',
            'ringColor' => 'var(--nova-legend-active)',
            'strokeDasharray' => number_format($strokeDash, 2, '.', '') . ' ' . number_format($circumference, 2, '.', ''),
        ];
    }

    private function loadManagerTeamMembers(User $user): Collection
    {
        if ($user->role !== 'manager') {
            return collect();
        }

        return User::where('manager_id', $user->id)
            ->select(['id', 'name', 'role', 'manager_id'])
            ->withCount([
                'assignedTasks as total_tasks',
                'assignedTasks as completed_tasks' => fn ($q) => $q->where('status', 'completed'),
                'assignedTasks as pending_tasks' => fn ($q) => $q->where('status', '!=', 'completed'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $member) {
                $total = (int) $member->total_tasks;
                $done = (int) $member->completed_tasks;
                $member->completion_pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;

                return $member;
            });
    }

    private function buildRolePerformanceStats(Carbon $weekStart, Carbon $weekEnd): array
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'role'])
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
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'projects_count' => (int) $u->projects_count,
                'moms_count' => (int) ($momsByCreator[$u->id] ?? 0),
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'weekly_completed' => (int) $u->weekly_completed_tasks,
                'completion_rate' => $rate,
            ];
        })->values()->all();
    }

    private function countByRole(array $rolePerformanceStats): array
    {
        $counts = ['admin' => 0, 'manager' => 0, 'staff' => 0];
        foreach ($rolePerformanceStats as $stat) {
            if (isset($counts[$stat['role']])) {
                $counts[$stat['role']]++;
            }
        }

        return $counts;
    }

    private function calculatePendingTasks(Collection $moms): int
    {
        $pendingCount = 0;
        foreach ($moms as $mom) {
            foreach ([$mom->client_tasks, $mom->developer_tasks] as $tasks) {
                foreach ($tasks as $task) {
                    if (is_array($task) && !empty($task['task']) && (($task['status'] ?? 'pending') === 'pending')) {
                        $pendingCount++;
                    }
                }
            }
        }

        return $pendingCount;
    }

    private function calculateOverdueTasks(Collection $moms): int
    {
        $overdueCount = 0;
        $today = Carbon::today();
        foreach ($moms as $mom) {
            foreach ([$mom->client_tasks, $mom->developer_tasks] as $tasks) {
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
