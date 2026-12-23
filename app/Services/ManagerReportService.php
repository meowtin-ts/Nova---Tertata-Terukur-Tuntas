<?php

namespace App\Services;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;

/**
 * Builds Manager Report statistics and dispatches report notifications to other Managers.
 */
class ManagerReportService
{
    public function buildIndexData(User $user): array
    {
        ['stats' => $stats, 'projectQuery' => $projectQuery] = $this->buildReportSummary($user);

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $projects = (clone $projectQuery)->orderBy('project_name')->get(['id', 'project_name']);
        $managers = User::where('role', 'manager')->orderBy('name')->get(['id', 'name', 'email']);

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
            'clients' => $clients,
            'projects' => $projects,
            'managers' => $managers,
        ];
    }

    public function sendToManager(User $sender, string $managerId, ?string $note): int
    {
        if ($managerId === 'all') {
            $managerIds = User::where('role', 'manager')->pluck('id')->all();
        } else {
            $targetManager = User::where('role', 'manager')->findOrFail((int) $managerId);
            $managerIds = [$targetManager->id];
        }

        ['stats' => $stats] = $this->buildReportSummary($sender);

        return NotificationService::notifyManagerReportSent($sender, $managerIds, $stats, $note);
    }

    public function buildReportSummary(?User $user): array
    {
        $projectQuery = Project::query();
        $momQuery = MinutesOfMeeting::query();

        if ($user) {
            $teamIds = $user->role === 'manager' ? $user->teamMemberIdsWithSelf() : null;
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
