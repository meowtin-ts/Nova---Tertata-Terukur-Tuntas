<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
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
        ['stats' => $stats, 'projectQuery' => $projectQuery] = $this->buildReportSummary($user);

        $clients = Client::orderBy('client_name')->get(['id', 'client_name']);
        $projects = (clone $projectQuery)->orderBy('project_name')->get(['id', 'project_name']);
        $admins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name', 'email']);

        return view('pages.manager-report.index', compact('stats', 'breadcrumb', 'clients', 'projects', 'admins'));
    }

    public function sendToAdmin(Request $request)
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['manager', 'admin'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'admin_id' => ['required', 'string'],
            'note'     => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['admin_id'] === 'all') {
            $adminIds = User::where('role', 'admin')->pluck('id')->all();
        } else {
            $targetAdmin = User::where('role', 'admin')->findOrFail((int) $validated['admin_id']);
            $adminIds = [$targetAdmin->id];
        }

        ['stats' => $stats] = $this->buildReportSummary($user);
        $sentCount = NotificationService::notifyManagerReportSent(
            $user,
            $adminIds,
            $stats,
            $validated['note'] ?? null
        );

        return response()->json([
            'status'     => true,
            'sent_count' => $sentCount,
            'message'    => $sentCount > 0
                ? "Report berhasil dikirim ke {$sentCount} Admin."
                : 'Tidak ada Admin tujuan lain yang menerima notifikasi.',
        ]);
    }

    private function buildReportSummary(?User $user): array
    {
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
            $devTasks = $mom->developer_tasks;
            $cliTasks = $mom->client_tasks;

            $developerTaskTotal += count(array_filter($devTasks, fn ($t) => is_array($t) && !empty($t['task'])));
            $clientTaskTotal += count(array_filter($cliTasks, fn ($t) => is_array($t) && !empty($t['task'])));
        }

        $totalTask = $developerTaskTotal + $clientTaskTotal;

        $projectSummary = (clone $projectQuery)->selectRaw(
            "COUNT(*) as total, " .
            "SUM(CASE WHEN status = 'planning' THEN 1 ELSE 0 END) as planning, " .
            "SUM(CASE WHEN status = 'running' THEN 1 ELSE 0 END) as running, " .
            "SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed, " .
            "SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled"
        )->first();

        $stats = [
            'total'      => (int) ($projectSummary->total ?? 0),
            'planning'   => (int) ($projectSummary->planning ?? 0),
            'running'    => (int) ($projectSummary->running ?? 0),
            'completed'  => (int) ($projectSummary->completed ?? 0),
            'cancelled'  => (int) ($projectSummary->cancelled ?? 0),
            'total_mom'  => (clone $momQuery)->whereYear('meeting_date', now()->year)->whereMonth('meeting_date', now()->month)->count(),
            'developer'  => $developerTaskTotal,
            'client'     => $clientTaskTotal,
            'total_task' => $totalTask,
        ];

        return compact('stats', 'projectQuery', 'momQuery');
    }
}
