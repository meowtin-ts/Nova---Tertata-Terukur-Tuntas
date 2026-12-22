<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\SendManagerReportRequest;
use App\Services\ManagerReportService;
use Barryvdh\DomPDF\Facade\Pdf;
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
     * Download the Manager Report as a real PDF file, using the same filters
     * as the on-screen tables.
     */
    public function exportPdf(Request $request, ManagerReportService $reportService)
    {
        $user = Auth::user();
        ['stats' => $stats, 'projectQuery' => $projectQuery, 'momQuery' => $momQuery] = $reportService->buildReportSummary($user);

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

        $momQuery = clone $momQuery;
        if ($search !== '') {
            $momQuery->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }
        if ($request->filled('project_id')) {
            $momQuery->where('project_id', $request->input('project_id'));
        }
        if ($request->filled('client_id')) {
            $momQuery->whereHas('project', fn ($pq) => $pq->where('client_id', $request->input('client_id')));
        }
        $this->applyDateRangeFilter($momQuery, 'meeting_date', $request->input('date_range'), false);
        $moms = $momQuery->with('project')->orderByDesc('meeting_date')->limit(100)->get();

        $pdf = Pdf::loadView('pages.manager-report.pdf.manager-report', [
            'stats' => $stats,
            'projects' => $projects,
            'moms' => $moms,
            'generatedBy' => $user->name ?? 'Manager',
            'generatedAt' => now(),
            'filters' => [
                'search' => $search,
                'status' => (string) $request->input('status', ''),
                'project_id' => (string) $request->input('project_id', ''),
                'client_id' => (string) $request->input('client_id', ''),
                'date_range' => (string) $request->input('date_range', ''),
            ],
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Laporan_Manager_' . now()->format('Ymd_His') . '.pdf');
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
