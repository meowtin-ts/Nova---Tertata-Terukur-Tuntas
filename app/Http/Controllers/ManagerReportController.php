<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\SendManagerReportRequest;
use App\Services\ManagerReportService;
use App\Support\Csv;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ManagerReportController extends Controller
{
    public function index(Request $request, ManagerReportService $reportService)
    {
        $data = $reportService->buildIndexData(Auth::user());
        $data['reportFilters'] = [
            [
                'type' => 'select',
                'id' => 'filterReportStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status Project',
                'placeholderI18n' => 'report.all_project_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => $request->input('status', ''),
                'options' => [
                    ['value' => 'planning', 'label' => 'Perencanaan', 'i18n' => 'report.planning'],
                    ['value' => 'running', 'label' => 'Berjalan', 'i18n' => 'report.running'],
                    ['value' => 'completed', 'label' => 'Selesai', 'i18n' => 'report.completed'],
                    ['value' => 'cancelled', 'label' => 'Dibatalkan', 'i18n' => 'report.cancelled'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterReportProject',
                'name' => 'project_id',
                'placeholder' => 'Semua Project',
                'placeholderI18n' => 'report.all_project',
                'searchPlaceholder' => 'Cari project...',
                'value' => (string) $request->input('project_id', ''),
                'options' => $data['projects']->map(fn ($p) => [
                    'value' => (string) $p->id,
                    'label' => $p->project_name,
                ])->values()->all(),
            ],
            [
                'type' => 'select',
                'id' => 'filterReportClient',
                'name' => 'client_id',
                'placeholder' => 'Semua Client',
                'placeholderI18n' => 'report.all_client',
                'searchPlaceholder' => 'Cari client...',
                'value' => (string) $request->input('client_id', ''),
                'options' => $data['clients']->map(fn ($c) => [
                    'value' => (string) $c->id,
                    'label' => $c->client_name,
                ])->values()->all(),
            ],
            [
                'type' => 'date-range',
                'id' => 'filterReportDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => $request->input('date_range', ''),
            ],
        ];

        $data['searchValue'] = (string) $request->input('search', '');
        $data['sortDir'] = $this->resolveSortDir($request, 'sort', 'asc');
        $data['managerReportConfigJson'] = json_encode([
            'projectDatatableUrl' => route('project.datatable'),
            'momDatatableUrl' => route('minutes-of-meeting.datatable'),
            'momBaseUrl' => url('minutes-of-meeting'),
        ]);

        return view('pages.manager-report.index', $data);
    }

    /**
     * Download the Manager Report project table as CSV, using the same
     * filters as the on-screen table.
     */
    public function export(Request $request, ManagerReportService $reportService)
    {
        $user = Auth::user();
        ['projectQuery' => $projectQuery] = $reportService->buildReportSummary($user);

        $search = trim((string) $request->input('search', ''));
        $like = $this->likeOperator();

        $projectQuery = clone $projectQuery;
        if ($search !== '') {
            $projectQuery->search($search, $like);
        }
        if ($request->filled('status')) {
            $projectQuery->where('status', $request->input('status'));
        }
        if ($request->filled('project_id')) {
            $projectQuery->where('projects.id', $request->input('project_id'));
        }
        if ($request->filled('client_id')) {
            $projectQuery->where('client_id', $request->input('client_id'));
        }
        $this->applyDateRangeFilter($projectQuery, 'projects.created_at', $request->input('date_range'));
        $projects = $projectQuery->with('client')->orderBy('project_name')->get();

        $headers = ['No', 'Nama Project', 'Client', 'Progres (%)', 'Status', 'Tenggat', 'PIC'];
        $rows = [];
        foreach ($projects as $index => $project) {
            $rows[] = [
                $index + 1,
                $project->project_name,
                $project->client->client_name ?? '-',
                (int) ($project->progress ?? 0),
                $project->status ?? 'planning',
                $project->end_date ? $project->end_date->format('Y-m-d') : '',
                $project->pic_internal ?? '',
            ];
        }

        if ($request->input('format') === 'csv') {
            return Csv::download(
                'laporan-manager-' . now()->format('Ymd-His') . '.csv',
                $headers,
                $rows
            );
        }

        return Xlsx::download(
            'laporan-manager-' . now()->format('Ymd-His') . '.xlsx',
            $headers,
            $rows
        );
    }

    public function sendToManager(SendManagerReportRequest $request, ManagerReportService $reportService)
    {
        $validated = $request->validated();
        $sentCount = $reportService->sendToManager(
            Auth::user(),
            $validated['manager_id'],
            $validated['note'] ?? null
        );

        return response()->json([
            'status' => true,
            'sent_count' => $sentCount,
            'message' => $sentCount > 0
                ? "Report berhasil dikirim ke {$sentCount} Manager."
                : 'Tidak ada Manager tujuan lain yang menerima notifikasi.',
        ]);
    }
}
