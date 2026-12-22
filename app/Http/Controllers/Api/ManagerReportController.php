<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\SendManagerReportRequest;
use App\Services\ManagerReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ManagerReportController extends Controller
{
    public function __construct(
        private readonly ManagerReportService $reportService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('view-manager-report');

        $data = $this->reportService->buildIndexData($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Data laporan berhasil diambil.',
            'data' => [
                'stats' => $data['stats'],
                'statusSegments' => $data['statusSegments'],
                'clients' => $data['clients'],
                'projects' => $data['projects'],
                'managers' => $data['managers'],
            ],
        ]);
    }

    public function sendToManager(SendManagerReportRequest $request): JsonResponse
    {
        Gate::authorize('send-manager-report');

        $validated = $request->validated();
        $sentCount = $this->reportService->sendToManager(
            $request->user(),
            (string) $validated['manager_id'],
            $validated['note'] ?? null
        );

        return response()->json([
            'status' => true,
            'message' => "Laporan berhasil dikirim ke {$sentCount} Manager.",
            'data' => [
                'sent_count' => $sentCount,
            ],
        ]);
    }
}

