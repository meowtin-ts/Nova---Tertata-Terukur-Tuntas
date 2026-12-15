<?php

namespace App\Services;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;

/**
 * Builds Manager Report statistics and dispatches report notifications to Admins.
 */
class ManagerReportService
{
    public function buildIndexData(User $user): array
    {
        ['stats' => $stats, 'projectQuery' => $projectQuery] = $this->buildReportSummary($user);

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $projects = (clone $projectQuery)->orderBy('project_name')->get(['id', 'project_name']);
        $admins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name', 'email']);
        $kanbanColumns = $this->buildKanbanColumns($projectQuery);

        $totalProjects = max((int) ($stats['total'] ?? 0), 1);
        $statusSegments = [
            ['key' => 'planning', 'label' => 'Planning', 'i18n' => 'project.status_planning', 'count' => (int) ($stats['planning'] ?? 0), 'colorClass' => 'bg-warning', 'pct' => round((($stats['planning'] ?? 0) / $totalProjects) * 100)],
            ['key' => 'running', 'label' => 'Running', 'i18n' => 'project.status_running', 'count' => (int) ($stats['running'] ?? 0), 'colorClass' => 'bg-primary', 'pct' => round((($stats['running'] ?? 0) / $totalProjects) * 100)],
            ['key' => 'completed', 'label' => 'Completed', 'i18n' => 'project.status_completed', 'count' => (int) ($stats['completed'] ?? 0), 'colorClass' => 'bg-success', 'pct' => round((($stats['completed'] ?? 0) / $totalProjects) * 100)],
            ['key' => 'cancelled', 'label' => 'Cancelled', 'i18n' => 'project.status_cancelled', 'count' => (int) ($stats['cancelled'] ?? 0), 'colorClass' => 'bg-danger', 'pct' => round((($stats['cancelled'] ?? 0) / $totalProjects) * 100)],
        ];

        return [
            'breadcrumb' => ['main' => 'Manager Report', 'sub' => 'Index'],
            'stats' => $stats,
            'statusSegments' => $statusSegments,
            'kanbanColumns' => $kanbanColumns,
            'clients' => $clients,
            'projects' => $projects,
            'admins' => $admins,
        ];
    }

    public function buildKanbanColumns($projectQuery): array
    {
        $items = (clone $projectQuery)
            ->with('client:id,client_name')
            ->withCount([
                'project_task as total_tasks_count',
                'project_task as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $columnsMeta = [
            'planning' => ['label' => 'Perencanaan', 'badge' => 'badge-light-primary'],
            'running' => ['label' => 'Berjalan', 'badge' => 'badge-light-info'],
            'completed' => ['label' => 'Selesai (Done)', 'badge' => 'badge-light-success'],
            'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'badge-light-danger'],
        ];

        $columns = [];
        foreach ($columnsMeta as $key => $meta) {
            $colProjects = $items->where('status', $key)->map(function ($proj) {
                $proj->display_progress = max(0, min(100, (int) ($proj->progress ?? 0)));
                return $proj;
            })->values();
            $columns[$key] = [
                'key' => $key,
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'projects' => $colProjects,
                'count' => $colProjects->count(),
            ];
        }

        return $columns;
    }

    public function updateProjectStatus(User $actor, Project $project, string $nextStatus, bool $force = false): array
    {
        if ($actor->role === 'manager') {
            $teamIds = $actor->teamMemberIdsWithSelf();
            $allowed = Project::query()
                ->visibleTo($actor, $teamIds)
                ->whereKey($project->id)
                ->exists();
            if (!$allowed) {
                abort(403, 'Anda tidak memiliki akses ke project ini.');
            }
        }

        $progress = max(0, min(100, (int) ($project->progress ?? 0)));

        if ($nextStatus === 'completed' && $progress < 100 && !$force) {
            return [
                'ok' => false,
                'requires_confirmation' => true,
                'progress' => $progress,
                'current_status' => $project->status,
                'message' => "Progres project masih {$progress}% (di bawah 100%). Pastikan konfirmasi sebelum menandai project selesai.",
            ];
        }

        $project->update([
            'status' => $nextStatus,
            'updated_by' => $actor->id,
        ]);

        ['stats' => $stats] = $this->buildReportSummary($actor);

        return [
            'ok' => true,
            'project' => $project->fresh('client:id,client_name'),
            'progress' => $progress,
            'stats' => $stats,
            'message' => $nextStatus === 'completed'
                ? 'Project berhasil ditandai Selesai dan masuk alur Kanban Selesai.'
                : 'Status project berhasil diperbarui.',
        ];
    }

    public function sendToAdmin(User $sender, string $adminId, ?string $note): int
    {
        if ($adminId === 'all') {
            $adminIds = User::where('role', 'admin')->pluck('id')->all();
        } else {
            $targetAdmin = User::where('role', 'admin')->findOrFail((int) $adminId);
            $adminIds = [$targetAdmin->id];
        }

        ['stats' => $stats] = $this->buildReportSummary($sender);

        return NotificationService::notifyManagerReportSent($sender, $adminIds, $stats, $note);
    }

    public function buildReportSummary(?User $user): array
    {
        $projectQuery = Project::query();
        $momQuery = MinutesOfMeeting::query();

        if ($user && $user->role === 'manager') {
            $teamIds = $user->teamMemberIdsWithSelf();
            $projectQuery->visibleTo($user, $teamIds);
            $momQuery->visibleTo($user, $teamIds);
        }

        $developerTaskTotal = 0;
        $clientTaskTotal = 0;

        $moms = (clone $momQuery)->select('developer_tasks', 'client_tasks')->get();

        foreach ($moms as $mom) {
            $developerTaskTotal += count(array_filter($mom->developer_tasks, fn ($t) => is_array($t) && !empty($t['task'])));
            $clientTaskTotal += count(array_filter($mom->client_tasks, fn ($t) => is_array($t) && !empty($t['task'])));
        }

        $projectSummary = (clone $projectQuery)->selectRaw(
            'COUNT(*) as total, ' .
            "SUM(CASE WHEN status = 'planning' THEN 1 ELSE 0 END) as planning, " .
            "SUM(CASE WHEN status = 'running' THEN 1 ELSE 0 END) as running, " .
            "SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed, " .
            "SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled"
        )->first();

        $stats = [
            'total' => (int) ($projectSummary->total ?? 0),
            'planning' => (int) ($projectSummary->planning ?? 0),
            'running' => (int) ($projectSummary->running ?? 0),
            'completed' => (int) ($projectSummary->completed ?? 0),
            'cancelled' => (int) ($projectSummary->cancelled ?? 0),
            'total_mom' => (clone $momQuery)->whereYear('meeting_date', now()->year)->whereMonth('meeting_date', now()->month)->count(),
            'developer' => $developerTaskTotal,
            'client' => $clientTaskTotal,
            'total_task' => $developerTaskTotal + $clientTaskTotal,
        ];

        return compact('stats', 'projectQuery', 'momQuery');
    }
}
