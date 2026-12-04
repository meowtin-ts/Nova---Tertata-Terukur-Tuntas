<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ManagerReportController extends Controller
{
    public function index()
    {
        $breadcrumb = [
            'main' => 'Manager Report',
            'sub'  => 'Index',
        ];

        $user = Auth::user();
        $projectQuery = Project::query();
        $momQuery = MinutesOfMeeting::query();

        if ($user && $user->role === 'manager') {
            $teamIds = User::where('manager_id', $user->id)->pluck('id')->push($user->id);
            $projectQuery->where(function ($q) use ($user, $teamIds) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('project_task', fn ($tq) => $tq->whereIn('user_id', $teamIds));
            });
            $momQuery->where(function ($q) use ($user, $teamIds) {
                $q->whereIn('created_by', $teamIds)
                    ->orWhereHas('project', fn ($pq) => $pq->where('created_by', $user->id));
            });
        }

        $developerTaskTotal = 0;
        $clientTaskTotal = 0;

        $moms = (clone $momQuery)->select('developer_tasks', 'client_tasks')->get();

        foreach ($moms as $mom) {
            $devTasks = $this->normalizeTasks($mom->developer_tasks);
            $cliTasks = $this->normalizeTasks($mom->client_tasks);

            $developerTaskTotal += count(array_filter($devTasks, fn ($t) => is_array($t) && !empty($t['task'])));
            $clientTaskTotal += count(array_filter($cliTasks, fn ($t) => is_array($t) && !empty($t['task'])));
        }

        $totalTask = $developerTaskTotal + $clientTaskTotal;

        $stats = [
            'total'      => (clone $projectQuery)->count(),
            'planning'   => (clone $projectQuery)->where('status', 'planning')->count(),
            'running'    => (clone $projectQuery)->where('status', 'running')->count(),
            'completed'  => (clone $projectQuery)->where('status', 'completed')->count(),
            'cancelled'  => (clone $projectQuery)->where('status', 'cancelled')->count(),
            'total_mom'  => (clone $momQuery)->whereYear('meeting_date', now()->year)->whereMonth('meeting_date', now()->month)->count(),
            'developer'  => $developerTaskTotal,
            'client'     => $clientTaskTotal,
            'total_task' => $totalTask,
        ];

        $clients = Client::orderBy('client_name')->get();
        $projects = (clone $projectQuery)->orderBy('project_name')->get();

        return view('pages.manager-report.index', compact('stats', 'breadcrumb', 'clients', 'projects'));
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
}
